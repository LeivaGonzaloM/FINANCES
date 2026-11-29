<?php

namespace App\Controller;

use App\Dto\TransactionFilter;
use App\Entity\Transaction;
use App\Entity\User;
use App\Form\TransactionFormType;
use App\Repository\AccountRepository;
use App\Repository\CategoryRepository;
use App\Repository\TransactionRepository;
use App\Service\FinanceAlertService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class TransactionController extends AbstractController
{
    #[Route('/movimientos', name: 'app_transactions', methods: ['GET'])]
    public function index(
        #[MapQueryString(validationFailedStatusCode: 400)] TransactionFilter $filter,
        TransactionRepository $transactions,
        AccountRepository $accounts,
        CategoryRepository $categories,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('app/transactions/index.html.twig', [
            'transactions' => $transactions->findForUser($user, $filter),
            'accounts' => $accounts->findByUserOrdered($user),
            'categories' => $categories->findByUserOrdered($user),
            'filter' => $filter,
        ]);
    }

    #[Route('/movimientos/nuevo/formulario', name: 'app_transaction_form', methods: ['GET'])]
    public function modal(): Response
    {
        $transaction = new Transaction();
        $transaction->setUser($this->getUser());
        $transaction->setSincronizado(true);

        return $this->render('app/_modal_movimiento.html.twig', [
            'formulario' => $this->transactionForm($transaction)->createView(),
            'abierto' => false,
        ]);
    }

    #[Route('/movimientos/nuevo', name: 'app_transaction_new', methods: ['POST'])]
    public function new(Request $request, EntityManagerInterface $em, FinanceAlertService $alerts): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $transaction = new Transaction();
        $transaction->setUser($user);
        $transaction->setSincronizado(true);

        $form = $this->transactionForm(
            $transaction,
            null,
            $request->headers->has('X-Finance-Replay'),
        );
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($transaction);
            $em->flush();
            $alerts->sync($user);
            $this->addFlash('success', 'Movimiento guardado correctamente.');

            if ($request->headers->has('X-Finance-Replay')) {
                return new JsonResponse(
                    ['saved' => true, 'id' => $transaction->getId()],
                    Response::HTTP_OK,
                    ['X-Finance-Saved' => '1'],
                );
            }

            $response = $this->redirectToRoute('app_transactions');
            $response->headers->set('X-Finance-Saved', '1');

            return $response;
        }

        // Renderizar el partial suelto con status 422 rompería la chrome de la
        // página que lo incluyó. Volvemos al listado con el error visible.
        $errores = [];
        foreach ($form->getErrors(true) as $error) {
            $errores[] = $error->getMessage();
        }
        $this->addFlash('danger', [] === $errores
            ? 'No se pudo guardar el movimiento.'
            : 'No se pudo guardar: '.implode(' ', $errores));

        return $this->redirectToRoute('app_transactions');
    }

    #[Route('/movimientos/{id}/editar', name: 'app_transaction_edit', methods: ['GET', 'POST'], requirements: ['id' => '\\d+'])]
    public function edit(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        TransactionRepository $transactions,
        FinanceAlertService $alerts,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $transaction = $this->findOwned($id, $transactions);

        $form = $this->transactionForm($transaction, $this->generateUrl('app_transaction_edit', ['id' => $transaction->getId()]));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $alerts->sync($user);
            $this->addFlash('success', 'Movimiento actualizado correctamente.');

            $response = $this->redirectToRoute('app_transactions');
            $response->headers->set('X-Finance-Saved', '1');

            return $response;
        }

        return $this->render('app/transactions/form.html.twig', [
            'form' => $form->createView(),
            'transaction' => $transaction,
        ]);
    }

    #[Route('/movimientos/{id}/eliminar', name: 'app_transaction_delete', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function delete(
        Request $request,
        int $id,
        EntityManagerInterface $em,
        TransactionRepository $transactions,
        FinanceAlertService $alerts,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $transaction = $this->findOwned($id, $transactions);

        if (!$this->isCsrfTokenValid('delete-transaction-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $em->remove($transaction);
        $em->flush();
        $alerts->sync($user);
        $this->addFlash('success', 'Movimiento eliminado correctamente.');

        $response = $this->redirectToRoute('app_transactions');
        $response->headers->set('X-Finance-Saved', '1');

        return $response;
    }

    private function findOwned(int $id, TransactionRepository $transactions): Transaction
    {
        $transaction = $transactions->findOneBy([
            'id' => $id,
            'user' => $this->getUser(),
        ]);

        if (null === $transaction) {
            throw $this->createNotFoundException('Movimiento no encontrado.');
        }

        return $transaction;
    }

    private function transactionForm(Transaction $transaction, ?string $action = null, bool $offlineReplay = false)
    {
        return $this->createForm(TransactionFormType::class, $transaction, [
            'action' => $action ?? $this->generateUrl('app_transaction_new'),
            'method' => 'POST',
            // El replay offline viene del SW con X-Finance-Replay: el propio
            // header es la defensa CSRF porque cross-site no puede enviarlo.
            'csrf_protection' => !$offlineReplay,
        ]);
    }
}
