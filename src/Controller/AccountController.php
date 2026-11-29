<?php

namespace App\Controller;

use App\Entity\Account;
use App\Entity\User;
use App\Form\AccountFormType;
use App\Repository\AccountRepository;
use App\Service\FinanceSummaryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    #[Route('/cuentas', name: 'app_accounts', methods: ['GET'])]
    public function index(FinanceSummaryService $summary): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('app/accounts/index.html.twig', [
            'cuentas' => $summary->forUser($user)['cuentas'],
        ]);
    }

    #[Route('/cuentas/nueva', name: 'app_account_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $account = new Account();
        $account->setUser($this->getUser());

        $form = $this->createForm(AccountFormType::class, $account, [
            'action' => $this->generateUrl('app_account_new'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($account);
            $em->flush();
            $this->addFlash('success', 'Cuenta creada correctamente.');

            return $this->redirectToRoute('app_accounts');
        }

        return $this->render('app/accounts/form.html.twig', [
            'form' => $form->createView(),
            'account' => $account,
            'title' => 'Nueva cuenta / billetera',
        ]);
    }

    #[Route('/cuentas/{id}/editar', name: 'app_account_edit', methods: ['GET', 'POST'], requirements: ['id' => '\\d+'])]
    public function edit(Request $request, int $id, EntityManagerInterface $em, AccountRepository $accounts): Response
    {
        $account = $this->findOwned($id, $accounts);

        $form = $this->createForm(AccountFormType::class, $account, [
            'action' => $this->generateUrl('app_account_edit', ['id' => $id]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Cuenta actualizada correctamente.');

            return $this->redirectToRoute('app_accounts');
        }

        return $this->render('app/accounts/form.html.twig', [
            'form' => $form->createView(),
            'account' => $account,
            'title' => 'Editar cuenta / billetera',
        ]);
    }

    #[Route('/cuentas/{id}/eliminar', name: 'app_account_delete', methods: ['POST'], requirements: ['id' => '\\d+'])]
    public function delete(Request $request, int $id, EntityManagerInterface $em, AccountRepository $accounts): Response
    {
        $account = $this->findOwned($id, $accounts);

        if (!$this->isCsrfTokenValid('delete-account-'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        if ($account->getTransactions()->count() > 0) {
            $this->addFlash('warning', 'No se puede eliminar una cuenta que tiene movimientos asociados.');

            return $this->redirectToRoute('app_accounts');
        }

        $em->remove($account);
        $em->flush();
        $this->addFlash('success', 'Cuenta eliminada correctamente.');

        return $this->redirectToRoute('app_accounts');
    }

    private function findOwned(int $id, AccountRepository $accounts): Account
    {
        $account = $accounts->findOneBy([
            'id' => $id,
            'user' => $this->getUser(),
        ]);

        if (null === $account) {
            throw $this->createNotFoundException('Cuenta no encontrada.');
        }

        return $account;
    }
}
