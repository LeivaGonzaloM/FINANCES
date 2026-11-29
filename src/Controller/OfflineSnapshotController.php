<?php

namespace App\Controller;

use App\Dto\TransactionFilter;
use App\Repository\AccountRepository;
use App\Repository\CategoryRepository;
use App\Repository\NotificationRepository;
use App\Repository\SavingsGoalRepository;
use App\Repository\ShortcutRepository;
use App\Repository\SpendingLimitRepository;
use App\Repository\TransactionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Snapshot local del panel. Se guarda en IndexedDB para que el cálculo de
 * balances, límites, objetivos y movimientos siga funcionando sin conexión.
 */
final class OfflineSnapshotController extends AbstractController
{
    #[Route('/api/offline/snapshot', name: 'app_offline_snapshot', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(
        TransactionRepository $transactions,
        AccountRepository $accounts,
        CategoryRepository $categories,
        ShortcutRepository $shortcuts,
        SpendingLimitRepository $limits,
        SavingsGoalRepository $goals,
        NotificationRepository $notifications,
    ): JsonResponse {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $transactionItems = [];
        foreach ($transactions->findForUser($user, new TransactionFilter()) as $transaction) {
            $transactionItems[] = [
                'id' => $transaction->getId(),
                'uuidOffline' => $transaction->getUuidOffline(),
                'tipo' => $transaction->getTipo(),
                'monto' => (float) $transaction->getMonto(),
                'descripcion' => $transaction->getDescripcion(),
                'fecha' => $transaction->getFecha()?->format('Y-m-d\TH:i:sP'),
                'accountId' => $transaction->getAccount()?->getId(),
                'accountNombre' => $transaction->getAccount()?->getNombre(),
                'categoryId' => $transaction->getCategory()?->getId(),
                'categoryNombre' => $transaction->getCategory()?->getNombre(),
                'sincronizado' => $transaction->isSincronizado(),
            ];
        }

        $accountItems = [];
        foreach ($accounts->findByUserOrdered($user) as $account) {
            $accountItems[] = [
                'id' => $account->getId(),
                'nombre' => $account->getNombre(),
                'tipo' => $account->getTipo(),
                'moneda' => $account->getMoneda(),
                'saldoInicial' => (float) $account->getSaldoInicial(),
                'movimientos' => $account->getTransactions()->count(),
            ];
        }

        $categoryItems = [];
        foreach ($categories->findByUserOrdered($user) as $category) {
            $categoryItems[] = [
                'id' => $category->getId(),
                'nombre' => $category->getNombre(),
                'tipo' => $category->getTipo(),
                'colorHex' => $category->getColorHex(),
                'icono' => $category->getIcono(),
            ];
        }

        $shortcutItems = [];
        foreach ($shortcuts->findByUserOrdered($user) as $shortcut) {
            $shortcutItems[] = [
                'id' => $shortcut->getId(),
                'nombre' => $shortcut->getNombre(),
                'icono' => $shortcut->getIcono(),
                'tipo' => $shortcut->getTipo(),
                'monto' => (float) $shortcut->getMonto(),
                'descripcion' => $shortcut->getDescripcion(),
                'dia' => $shortcut->getDia(),
                'avisoDias' => $shortcut->getAvisoDias(),
                'autoRegistrar' => $shortcut->isAutoRegistrar(),
                'activo' => $shortcut->isActivo(),
                'accountId' => $shortcut->getAccount()?->getId(),
                'categoryId' => $shortcut->getCategory()?->getId(),
            ];
        }

        $limitItems = [];
        foreach ($limits->findByUserOrdered($user) as $limit) {
            $limitItems[] = [
                'id' => $limit->getId(),
                'nombre' => $limit->getNombre(),
                'periodo' => $limit->getPeriodo(),
                'montoLimite' => (float) $limit->getMontoLimite(),
                'activo' => $limit->getActivo(),
                'categoryId' => $limit->getCategory()?->getId(),
            ];
        }

        $goalItems = [];
        foreach ($goals->findByUserOrdered($user) as $goal) {
            $goalItems[] = [
                'id' => $goal->getId(),
                'nombre' => $goal->getNombre(),
                'icono' => $goal->getIcono(),
                'descripcion' => $goal->getDescripcion(),
                'montoObjetivo' => (float) $goal->getMontoObjetivo(),
                'montoActual' => (float) $goal->getMontoActual(),
                'fechaObjetivo' => $goal->getFechaObjetivo()?->format('Y-m-d'),
                'completada' => $goal->getCompletada(),
                'progreso' => $goal->getProgreso(),
            ];
        }

        $notificationItems = [];
        foreach ($notifications->findForUserOrdered($user, 50) as $notification) {
            $notificationItems[] = [
                'id' => $notification->getId(),
                'tipo' => $notification->getTipo(),
                'titulo' => $notification->getTitulo(),
                'mensaje' => $notification->getMensaje(),
                'leido' => $notification->getLeido(),
                'createdAt' => $notification->getCreatedAt()?->format('Y-m-d\TH:i:sP'),
            ];
        }

        return new JsonResponse([
            'generatedAt' => (new \DateTimeImmutable())->format('Y-m-d\TH:i:sP'),
            'today' => (new \DateTimeImmutable('today'))->format('Y-m-d'),
            'user' => [
                'username' => $user->getUsername(),
                'email' => $user->getEmail(),
                'ocultarMontos' => true === ($user->getThemeConfig()['ocultar_montos'] ?? false),
            ],
            'transactions' => $transactionItems,
            'accounts' => $accountItems,
            'categories' => $categoryItems,
            'shortcuts' => $shortcutItems,
            'limits' => $limitItems,
            'goals' => $goalItems,
            'notifications' => $notificationItems,
            'unreadNotifications' => $notifications->countUnread($user),
        ], Response::HTTP_OK, ['Cache-Control' => 'no-store']);
    }
}
