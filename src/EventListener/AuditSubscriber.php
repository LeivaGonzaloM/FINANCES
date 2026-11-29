<?php

namespace App\EventListener;

use App\Entity\Auditoria;
use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\Persistence\ObjectManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Escribe la entidad Auditoria por cada cambio relevante y por cada login.
 *
 * Los eventos post* se agrupan y se persisten en postFlush para no llamar a
 * flush() desde dentro de un flush() en curso.
 */
#[AsDoctrineListener(event: Events::preUpdate)]
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
#[AsEventListener(event: LoginSuccessEvent::class, method: 'onLoginSuccess')]
final class AuditSubscriber
{
    /** @var array<int, array<string, mixed>> */
    private array $changeSets = [];

    /** @var array<int, array<string, mixed>> */
    private array $removedData = [];

    /** @var array<int, int|null> */
    private array $removedIds = [];

    /** @var list<Auditoria> */
    private array $pending = [];

    private bool $flushing = false;

    private readonly PropertyAccessorInterface $propertyAccessor;

    public function __construct(
        private readonly Security $security,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
    ) {
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Auditoria || $entity instanceof Notification) {
            return;
        }

        $changeSet = [];
        foreach ($args->getEntityChangeSet() as $field => $values) {
            if (!\is_array($values) || 2 !== \count($values)) {
                continue;
            }

            $changeSet[$field] = [$values[0], $values[1]];
        }

        $this->changeSets[spl_object_id($entity)] = $changeSet;
    }

    public function preRemove(PreRemoveEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Auditoria || $entity instanceof Notification) {
            return;
        }

        $oid = spl_object_id($entity);
        $this->removedData[$oid] = $this->snapshot($entity, $args->getObjectManager());
        $this->removedIds[$oid] = $this->entityId($entity, $args->getObjectManager());
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Auditoria || $entity instanceof Notification) {
            return;
        }

        $this->pending[] = $this->buildAudit('CREATE', $entity, $args, null, $this->snapshot($entity, $args->getObjectManager()));
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Auditoria || $entity instanceof Notification) {
            return;
        }

        $changeSet = $this->changeSets[spl_object_id($entity)] ?? [];
        unset($this->changeSets[spl_object_id($entity)]);

        $before = [];
        $after = [];
        foreach ($changeSet as $field => [$oldValue, $newValue]) {
            $before[$field] = $this->normalize($oldValue);
            $after[$field] = $this->normalize($newValue);
        }

        $this->pending[] = $this->buildAudit('UPDATE', $entity, $args, $before, $after);
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Auditoria || $entity instanceof Notification) {
            return;
        }

        $oid = spl_object_id($entity);
        $before = $this->removedData[$oid] ?? null;
        $entityId = $this->removedIds[$oid] ?? null;
        unset($this->removedData[$oid], $this->removedIds[$oid]);

        $this->pending[] = $this->buildAudit('DELETE', $entity, $args, $before, null, $entityId);
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ([] === $this->pending || $this->flushing) {
            return;
        }

        $entries = $this->pending;
        $this->pending = [];

        foreach ($entries as $entry) {
            $args->getObjectManager()->persist($entry);
        }

        $this->flushing = true;
        try {
            $args->getObjectManager()->flush();
        } finally {
            $this->flushing = false;
        }
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $audit = (new Auditoria())
            ->setAccion('LOGIN')
            ->setEntidadAfectada('User')
            ->setEntidadId($user->getId())
            ->setDatosNuevos(['email' => $user->getEmail()])
            ->setFechaHora(new \DateTime())
            ->setUser($user)
            ->setIpAddress($event->getRequest()->getClientIp())
            ->setUserAgent($event->getRequest()->headers->get('User-Agent'));

        $this->entityManager->persist($audit);
        $this->entityManager->flush();
    }

    /**
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    private function buildAudit(
        string $accion,
        object $entity,
        LifecycleEventArgs $args,
        ?array $before,
        ?array $after,
        ?int $entityId = null,
    ): Auditoria {
        $entityId ??= $this->entityId($entity, $args->getObjectManager());

        $actor = $this->security->getUser();
        $actor = $actor instanceof User ? $actor : null;

        $request = $this->requestStack->getCurrentRequest();

        $audit = (new Auditoria())
            ->setAccion($accion)
            ->setEntidadAfectada((new \ReflectionClass($entity))->getShortName())
            ->setEntidadId($entityId)
            ->setDatosAnteriores($before)
            ->setDatosNuevos($after)
            ->setFechaHora(new \DateTime())
            // Si se borra el propio usuario actor, dejar el FK a null para no violar la FK.
            ->setUser($entity instanceof User && $entity === $actor ? null : $actor)
            ->setIpAddress($request?->getClientIp())
            ->setUserAgent($request?->headers->get('User-Agent'));

        return $audit;
    }

    private function entityId(object $entity, ObjectManager $objectManager): ?int
    {
        $identifier = array_values(
            $objectManager->getClassMetadata($entity::class)->getIdentifierValues($entity),
        )[0] ?? null;

        return \is_numeric($identifier) ? (int) $identifier : null;
    }

    /** @return array<string, mixed> */
    private function snapshot(object $entity, ObjectManager $objectManager): array
    {
        $metadata = $objectManager->getClassMetadata($entity::class);
        $data = [];

        foreach ($metadata->getFieldNames() as $field) {
            if (!$this->propertyAccessor->isReadable($entity, $field)) {
                continue;
            }

            $data[$field] = $this->normalize($this->propertyAccessor->getValue($entity, $field));
        }

        foreach ($metadata->getAssociationNames() as $association) {
            if (!$this->propertyAccessor->isReadable($entity, $association)) {
                continue;
            }

            $related = $this->propertyAccessor->getValue($entity, $association);
            $data[$association] = $this->normalize($related);
        }

        return $data;
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::ATOM);
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($value instanceof \UnitEnum) {
            return $value->name;
        }

        if (\is_object($value)) {
            return method_exists($value, 'getId') ? $value->getId() : null;
        }

        if (\is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->normalize($item), $value);
        }

        return $value;
    }
}
