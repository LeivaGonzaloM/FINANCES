<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\AccountRepository;
use App\Repository\NotificationRepository;
use App\Repository\TransactionRepository;
use App\Repository\UserRepository;
use App\Service\ProfilePhotoStorage;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AccountRepository $accounts,
        private readonly TransactionRepository $transactions,
        private readonly NotificationRepository $notifications,
        private readonly ProfilePhotoStorage $photos,
    ) {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                ['label' => 'Usuarios', 'value' => $this->users->count([]), 'icon' => 'fa fa-users'],
                ['label' => 'Cuentas', 'value' => $this->accounts->count([]), 'icon' => 'fa fa-wallet'],
                ['label' => 'Movimientos', 'value' => $this->transactions->count([]), 'icon' => 'fa fa-right-left'],
                ['label' => 'Notificaciones', 'value' => $this->notifications->count([]), 'icon' => 'fa fa-bell'],
            ],
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('FINANCE$ <small>Admin</small>')
            ->setFaviconPath('icons/icon-192.png')
            ->setDefaultColorScheme('dark');
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addCssFile('styles/admin.css');
    }

    public function configureUserMenu(UserInterface $user): UserMenu
    {
        $menu = parent::configureUserMenu($user)
            ->setName($user instanceof User ? ($user->getUsername() ?? $user->getEmail()) : null)
            ->addMenuItems([
                MenuItem::linkToRoute('Mi perfil', 'fa fa-user-gear', 'admin_profile_index'),
                MenuItem::linkToUrl('Volver a FINANCE$', 'fa fa-arrow-left', '/home'),
            ]);

        if ($user instanceof User && null !== $this->photos->publicPath($user->getPersona()?->getFotoPerfil())) {
            $menu->displayUserAvatar()
                ->setAvatarUrl($this->photos->publicPath($user->getPersona()?->getFotoPerfil()));
        }

        return $menu;
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Panel', 'fa fa-gauge-high');

        yield MenuItem::section('Gestión Financiera');
        yield MenuItem::linkTo(AccountCrudController::class, 'Cuentas', 'fa fa-wallet');
        yield MenuItem::linkTo(TransactionCrudController::class, 'Transacciones', 'fa fa-right-left');
        yield MenuItem::linkTo(CategoryCrudController::class, 'Categorías', 'fa fa-tags');
        yield MenuItem::linkTo(SpendingLimitCrudController::class, 'Límites de gasto', 'fa fa-triangle-exclamation');
        yield MenuItem::linkTo(SavingsGoalCrudController::class, 'Objetivos de ahorro', 'fa fa-piggy-bank');

        yield MenuItem::section('Catálogos');
        yield MenuItem::linkTo(CurrencyCrudController::class, 'Monedas', 'fa fa-coins')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(WalletTypeCrudController::class, 'Tipos de billetera', 'fa fa-credit-card')->setPermission('ROLE_ADMIN');

        yield MenuItem::section('Usuarios y Sistema');
        yield MenuItem::linkToRoute('Mi perfil', 'fa fa-user-gear', 'admin_profile_index');
        yield MenuItem::linkTo(UserCrudController::class, 'Usuarios', 'fa fa-users');
        yield MenuItem::linkTo(PersonaCrudController::class, 'Perfiles', 'fa fa-id-card');
        yield MenuItem::linkTo(NotificationCrudController::class, 'Notificaciones', 'fa fa-bell');
        yield MenuItem::linkTo(AuditoriaCrudController::class, 'Auditoría', 'fa fa-shield-halved');
    }
}
