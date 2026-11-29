<?php

namespace App\Controller;

use App\Entity\SpendingLimit;
use App\Entity\User;
use App\Form\SpendingLimitFormType;
use App\Repository\SpendingLimitRepository;
use App\Service\FinanceAlertService;
use App\Service\FinanceSummaryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class LimitController extends AbstractController
{
    #[Route('/limites', name: 'app_limits', methods: ['GET'])]
    public function index(Request $request, FinanceAlertService $alerts, FinanceSummaryService $summary): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $alerts->sync($user);
        $data = $summary->forUser($user);

        $estadosValidos = ['todos', 'activos', 'superados', 'pausados'];
        $estado = (string) $request->query->get('estado', 'todos');
        if (!\in_array($estado, $estadosValidos, true)) {
            $estado = 'todos';
        }

        $stats = [
            'todos' => \count($data['limites']),
            'activos' => 0,
            'superados' => 0,
            'pausados' => 0,
        ];
        foreach ($data['limites'] as $item) {
            if ($item['entity']->isActivo()) {
                ++$stats['activos'];
            } else {
                ++$stats['pausados'];
            }
            if ($item['porcentaje'] >= 100) {
                ++$stats['superados'];
            }
        }

        $limits = array_values(array_filter($data['limites'], static function (array $item) use ($estado): bool {
            $limit = $item['entity'];

            return match ($estado) {
                'activos' => $limit->isActivo(),
                'pausados' => !$limit->isActivo(),
                'superados' => $item['porcentaje'] >= 100,
                default => true,
            };
        }));

        return $this->render('app/limits/index.html.twig', [
            'limits' => $limits,
            'stats' => $stats,
            'estado' => $estado,
        ]);
    }

    #[Route('/limites/nuevo', name: 'app_limit_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FinanceAlertService $alerts): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $limit = new SpendingLimit();
        $limit->setUser($user);

        $form = $this->createForm(SpendingLimitFormType::class, $limit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($limit);
            $em->flush();
            $alerts->sync($user);
            $this->addFlash('success', 'Límite de gasto creado. Te avisaremos si te acercás al tope.');

            return $this->redirectToRoute('app_limits');
        }

        return $this->render('app/limits/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nuevo presupuesto por categoría',
        ]);
    }

    #[Route('/limites/{id}/editar', name: 'app_limit_edit', methods: ['GET', 'POST'], requirements: ['id' => '\\d+'])]
    public function edit(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        SpendingLimitRepository $limits,
        FinanceAlertService $alerts,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $limit = $this->findOwned($id, $limits);

        $form = $this->createForm(SpendingLimitFormType::class, $limit, [
            'action' => $this->generateUrl('app_limit_edit', ['id' => $limit->getId()]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $limit->setAlertaPeriodo(null);
            $em->flush();
            $alerts->sync($user);
            $this->addFlash('success', 'Límite actualizado correctamente.');

            return $this->redirectToRoute('app_limits');
        }

        return $this->render('app/limits/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar presupuesto por categoría',
        ]);
    }

    #[Route('/limites/{id}/estado', name: 'app_limit_toggle', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function toggle(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        SpendingLimitRepository $limits,
        FinanceAlertService $alerts,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $limit = $this->findOwned($id, $limits);

        if (!$request->headers->has('X-Finance-Replay')
            && !$this->isCsrfTokenValid('toggle-limit-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $limit->setActivo(!$limit->isActivo());
        if ($limit->isActivo()) {
            $limit->setAlertaPeriodo(null);
        }
        $em->flush();
        $alerts->sync($user);
        $this->addFlash('success', $limit->isActivo() ? 'Límite reactivado.' : 'Límite pausado. No volverá a avisarte hasta que lo actives.');

        if ($request->headers->has('X-Finance-Replay')) {
            return new JsonResponse(['saved' => true], Response::HTTP_OK, ['X-Finance-Saved' => '1']);
        }

        $response = $this->redirectToRoute('app_limits');
        $response->headers->set('X-Finance-Saved', '1');

        return $response;
    }

    #[Route('/limites/{id}/eliminar', name: 'app_limit_delete', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function delete(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        SpendingLimitRepository $limits,
    ): Response {
        $limit = $this->findOwned($id, $limits);

        if (!$this->isCsrfTokenValid('delete-limit-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $em->remove($limit);
        $em->flush();
        $this->addFlash('success', 'Límite eliminado correctamente.');

        return $this->redirectToRoute('app_limits');
    }

    private function findOwned(int $id, SpendingLimitRepository $limits): SpendingLimit
    {
        $limit = $limits->findOneBy([
            'id' => $id,
            'user' => $this->getUser(),
        ]);

        if (null === $limit) {
            throw $this->createNotFoundException('Límite no encontrado.');
        }

        return $limit;
    }
}
