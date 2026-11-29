<?php

namespace App\Controller;

use App\Entity\SavingsGoal;
use App\Entity\User;
use App\Form\SavingsGoalFormType;
use App\Repository\SavingsGoalRepository;
use App\Service\FinanceAlertService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class GoalController extends AbstractController
{
    #[Route('/ahorros', name: 'app_goals', methods: ['GET'])]
    public function index(Request $request, SavingsGoalRepository $goals, FinanceAlertService $alerts): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $alerts->sync($user);

        $estadosValidos = ['todos', 'en_curso', 'completados'];
        $estado = (string) $request->query->get('estado', 'todos');
        if (!\in_array($estado, $estadosValidos, true)) {
            $estado = 'todos';
        }

        $todos = $goals->findByUserOrdered($user);
        $stats = [
            'todos' => \count($todos),
            'en_curso' => 0,
            'completados' => 0,
            'ahorrado' => 0.0,
            'objetivo' => 0.0,
        ];

        foreach ($todos as $goal) {
            if ($goal->isCompletada()) {
                ++$stats['completados'];
            } else {
                ++$stats['en_curso'];
            }
            $stats['ahorrado'] += (float) $goal->getMontoActual();
            $stats['objetivo'] += (float) $goal->getMontoObjetivo();
        }

        $filtrados = array_values(array_filter($todos, static function (SavingsGoal $goal) use ($estado): bool {
            return match ($estado) {
                'en_curso' => !$goal->isCompletada(),
                'completados' => $goal->isCompletada(),
                default => true,
            };
        }));

        return $this->render('app/goals/index.html.twig', [
            'goals' => $filtrados,
            'stats' => $stats,
            'estado' => $estado,
        ]);
    }

    #[Route('/ahorros/nuevo', name: 'app_goal_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FinanceAlertService $alerts): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $goal = new SavingsGoal();
        $goal->setUser($user);

        $form = $this->createForm(SavingsGoalFormType::class, $goal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($goal);
            $em->flush();
            $alerts->syncGoal($user, $goal);
            $em->flush();
            $this->addFlash('success', 'Objetivo creado. Vas a recibir avisos con tu progreso.');

            return $this->redirectToRoute('app_goals');
        }

        return $this->render('app/goals/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nueva meta de ahorro',
        ]);
    }

    #[Route('/ahorros/{id}/editar', name: 'app_goal_edit', methods: ['GET', 'POST'], requirements: ['id' => '\\d+'])]
    public function edit(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        SavingsGoalRepository $goals,
        FinanceAlertService $alerts,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $goal = $this->findOwned($id, $goals);

        $form = $this->createForm(SavingsGoalFormType::class, $goal, [
            'action' => $this->generateUrl('app_goal_edit', ['id' => $goal->getId()]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $alerts->syncGoal($user, $goal);
            $em->flush();
            $this->addFlash('success', 'Objetivo actualizado correctamente.');

            return $this->redirectToRoute('app_goals');
        }

        return $this->render('app/goals/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar meta de ahorro',
        ]);
    }

    #[Route('/ahorros/{id}/aportar', name: 'app_goal_contribute', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function contribute(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        SavingsGoalRepository $goals,
        FinanceAlertService $alerts,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $goal = $this->findOwned($id, $goals);

        if (!$request->headers->has('X-Finance-Replay')
            && !$this->isCsrfTokenValid('goal-contribute-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $monto = (float) $request->request->get('monto', 0);
        if ($monto <= 0.0) {
            $this->addFlash('danger', 'Ingresá un monto mayor que cero.');

            return $this->redirectToRoute('app_goals');
        }

        $actual = number_format((float) $goal->getMontoActual() + $monto, 2, '.', '');
        $goal->setMontoActual($actual);
        $alerts->syncGoal($user, $goal);
        $em->flush();
        $this->addFlash('success', 'Aporte registrado correctamente.');

        if ($request->headers->has('X-Finance-Replay')) {
            return new JsonResponse(['saved' => true], Response::HTTP_OK, ['X-Finance-Saved' => '1']);
        }

        $response = $this->redirectToRoute('app_goals');
        $response->headers->set('X-Finance-Saved', '1');

        return $response;
    }

    #[Route('/ahorros/{id}/eliminar', name: 'app_goal_delete', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function delete(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        SavingsGoalRepository $goals,
    ): Response {
        $goal = $this->findOwned($id, $goals);

        if (!$this->isCsrfTokenValid('delete-goal-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $em->remove($goal);
        $em->flush();
        $this->addFlash('success', 'Objetivo eliminado correctamente.');

        return $this->redirectToRoute('app_goals');
    }

    private function findOwned(int $id, SavingsGoalRepository $goals): SavingsGoal
    {
        $goal = $goals->findOneBy([
            'id' => $id,
            'user' => $this->getUser(),
        ]);

        if (null === $goal) {
            throw $this->createNotFoundException('Objetivo no encontrado.');
        }

        return $goal;
    }
}
