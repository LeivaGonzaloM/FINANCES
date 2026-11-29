<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Service\RecurringShortcutService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class NotificationController extends AbstractController
{
    #[Route('/notificaciones', name: 'app_notifications', methods: ['GET'])]
    public function index(
        Request $request,
        NotificationRepository $notifications,
        RecurringShortcutService $recurrentes,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $recurrentes->sync($user);

        $filtrosValidos = [
            'todas',
            'sin_leer',
            Notification::TYPE_CONTACT,
            Notification::TYPE_LIMIT,
            Notification::TYPE_GOAL,
            Notification::TYPE_REMINDER,
        ];
        $filtro = (string) $request->query->get('filtro', 'todas');
        if (!\in_array($filtro, $filtrosValidos, true)) {
            $filtro = 'todas';
        }

        $unread = $notifications->countUnread($user);

        return $this->render('app/notifications/index.html.twig', [
            'notifications' => $notifications->findForUserOrdered($user, 100, $filtro),
            'unread' => $unread,
            'total' => $notifications->countForUser($user),
            'counts' => [
                'todas' => $notifications->countForUser($user),
                'sin_leer' => $unread,
                Notification::TYPE_CONTACT => $notifications->countForUser($user, Notification::TYPE_CONTACT),
                Notification::TYPE_LIMIT => $notifications->countForUser($user, Notification::TYPE_LIMIT),
                Notification::TYPE_GOAL => $notifications->countForUser($user, Notification::TYPE_GOAL),
                Notification::TYPE_REMINDER => $notifications->countForUser($user, Notification::TYPE_REMINDER),
            ],
            'filtro' => $filtro,
        ]);
    }

    #[Route('/notificaciones/{id}/leer', name: 'app_notification_read', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function read(Request $request, int $id, EntityManagerInterface $em, NotificationRepository $notifications): Response
    {
        $notification = $this->findOwned($id, $notifications);

        if (!$request->headers->has('X-Finance-Replay')
            && !$this->isCsrfTokenValid('notification-read-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $notification->marcarLeida();
        $em->flush();
        $this->addFlash('success', 'Notificación marcada como leída.');

        if ($request->headers->has('X-Finance-Replay')) {
            return new JsonResponse(['saved' => true], Response::HTTP_OK, ['X-Finance-Saved' => '1']);
        }

        $response = $this->redirectToRoute('app_notifications');
        $response->headers->set('X-Finance-Saved', '1');

        return $response;
    }

    #[Route('/notificaciones/recientes', name: 'app_notifications_recentes', methods: ['GET'])]
    public function recientes(NotificationRepository $notifications): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $items = array_map(
            static fn (Notification $n) => [
                'id' => $n->getId(),
                'titulo' => $n->getTitulo(),
                'mensaje' => $n->getMensaje(),
                'tipo' => $n->getTipo(),
                'tipoLabel' => $n->getTipoLabel(),
                'tipoIcon' => $n->getTipoIcon(),
                'leido' => $n->isLeido(),
                'createdAt' => $n->getCreatedAt?->format('d/m H:i') ?? '',
                'url' => $this->generateUrl('app_notifications'),
            ],
            $notifications->findLatestForUser($user, 5)
        );

        return new JsonResponse(['items' => $items]);
    }

    #[Route('/notificaciones/leer-todas', name: 'app_notifications_read_all', methods: ['POST'])]
    public function readAll(Request $request, NotificationRepository $notifications): Response
    {
        if (!$request->headers->has('X-Finance-Replay')
            && !$this->isCsrfTokenValid('notifications-read-all', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $notifications->markAllAsRead($user);
        $this->addFlash('success', 'Todas las notificaciones quedaron marcadas como leídas.');

        if ($request->headers->has('X-Finance-Replay')) {
            return new JsonResponse(['saved' => true], Response::HTTP_OK, ['X-Finance-Saved' => '1']);
        }

        $response = $this->redirectToRoute('app_notifications');
        $response->headers->set('X-Finance-Saved', '1');

        return $response;
    }

    private function findOwned(int $id, NotificationRepository $notifications): Notification
    {
        $notification = $notifications->findOneBy([
            'id' => $id,
            'user' => $this->getUser(),
        ]);

        if (null === $notification) {
            throw $this->createNotFoundException('Notificación no encontrada.');
        }

        return $notification;
    }
}
