<?php

namespace App\Controller;

use App\Entity\Shortcut;
use App\Entity\User;
use App\Form\ShortcutFormType;
use App\Repository\ShortcutRepository;
use App\Service\RecurringShortcutService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ShortcutController extends AbstractController
{
    #[Route('/atajos', name: 'app_shortcuts', methods: ['GET'])]
    public function index(
        ShortcutRepository $shortcuts,
        RecurringShortcutService $recurrentes,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $recurrentes->sync($user);

        return $this->render('app/shortcuts/index.html.twig', [
            'shortcuts' => $shortcuts->findByUserOrdered($user),
            'hoy' => new \DateTimeImmutable('today'),
        ]);
    }

    #[Route('/atajos/nuevo', name: 'app_shortcut_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $shortcut = new Shortcut();
        $shortcut->setUser($this->getUser());

        return $this->handleForm($request, $em, $shortcut, 'app_shortcut_new', 'Suscripción creada correctamente.');
    }

    #[Route('/atajos/{id}/editar', name: 'app_shortcut_edit', methods: ['GET', 'POST'], requirements: ['id' => '\\d+'])]
    public function edit(Request $request, int $id, EntityManagerInterface $em, ShortcutRepository $shortcuts): Response
    {
        $shortcut = $this->findOwned($id, $shortcuts);

        return $this->handleForm(
            $request,
            $em,
            $shortcut,
            'app_shortcut_edit',
            'Suscripción actualizada correctamente.',
            ['id' => $id],
        );
    }

    #[Route('/atajos/{id}/eliminar', name: 'app_shortcut_delete', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function delete(Request $request, int $id, EntityManagerInterface $em, ShortcutRepository $shortcuts): Response
    {
        $shortcut = $this->findOwned($id, $shortcuts);

        if (!$this->isCsrfTokenValid('delete-shortcut-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $em->remove($shortcut);
        $em->flush();
        $this->addFlash('success', 'Suscripción eliminada correctamente.');

        return $this->redirectToRoute('app_shortcuts');
    }

    /**
     * @param array<string, int> $routeParameters
     */
    private function handleForm(
        Request $request,
        EntityManagerInterface $em,
        Shortcut $shortcut,
        string $route,
        string $successMessage,
        array $routeParameters = [],
    ): Response {
        $form = $this->createForm(ShortcutFormType::class, $shortcut, [
            'action' => $this->generateUrl($route, $routeParameters),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null === $shortcut->getId()) {
                $em->persist($shortcut);
            }
            $em->flush();
            $this->addFlash('success', $successMessage);

            return $this->redirectToRoute('app_shortcuts');
        }

        return $this->render('app/shortcuts/form.html.twig', [
            'form' => $form->createView(),
            'shortcut' => $shortcut,
            'title' => null === $shortcut->getId() ? 'Nueva suscripción' : 'Editar suscripción',
        ]);
    }

    private function findOwned(int $id, ShortcutRepository $shortcuts): Shortcut
    {
        $shortcut = $shortcuts->findOneBy([
            'id' => $id,
            'user' => $this->getUser(),
        ]);

        if (null === $shortcut) {
            throw $this->createNotFoundException('Suscripción no encontrada.');
        }

        return $shortcut;
    }
}
