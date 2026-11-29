<?php

namespace App\Controller;

use App\Dto\ContactMessage;
use App\Dto\PrivacyConfigDto;
use App\Dto\ThemeConfigDto;
use App\Dto\ThemePresetDto;
use App\Form\ContactFormType;
use App\Service\ContactService;
use App\Service\FinanceAlertService;
use App\Service\FinanceChartService;
use App\Service\FinanceSummaryService;
use App\Service\RecurringShortcutService;
use App\Theme\ThemeCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AppController extends AbstractController
{
    public function __construct(
        #[Autowire(service: 'limiter.contact_form')]
        private readonly RateLimiterFactory $contactLimiter,
    ) {
    }

    #[Route('/', name: 'app_landing', methods: ['GET', 'POST'])]
    public function index(Request $request, ContactService $contacts): Response
    {
        if ($request->isMethod('POST')) {
            $limit = $this->contactLimiter->create($request->getClientIp() ?? 'anon')->consume();
            if (!$limit->isAccepted()) {
                $this->addFlash('error', 'Demasiados mensajes en poco tiempo. Probá de nuevo en unos minutos.');

                return $this->redirectToRoute('app_landing');
            }
        }

        $form = $this->createForm(ContactFormType::class, new ContactMessage());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ContactMessage $message */
            $message = $form->getData();
            $contacts->send($message);
            $this->addFlash('success', 'Mensaje enviado. Te responderemos a la brevedad.');

            return $this->redirectToRoute('app_landing');
        }

        return $this->render('app/index.html.twig', [
            'contactForm' => $form->createView(),
            'contactOpen' => $form->isSubmitted(),
        ]);
    }

    #[Route('/home', name: 'app_home')]
    #[IsGranted('ROLE_USER')]
    public function home(
        Request $request,
        FinanceSummaryService $summary,
        FinanceChartService $graficos,
        FinanceAlertService $alerts,
        RecurringShortcutService $recurrentes,
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $recurrentes->sync($user);
        $alerts->sync($user);

        $periodosValidos = [
            FinanceSummaryService::PERIOD_DAY,
            FinanceSummaryService::PERIOD_MONTH,
            FinanceSummaryService::PERIOD_YEAR,
            FinanceSummaryService::PERIOD_ALL,
        ];
        $periodo = (string) $request->query->get('periodo', FinanceSummaryService::PERIOD_MONTH);
        if (!\in_array($periodo, $periodosValidos, true)) {
            $periodo = FinanceSummaryService::PERIOD_MONTH;
        }

        $resumen = $summary->forUser($user, $periodo);

        return $this->render('app/home.html.twig', [
            'summary' => $resumen,
            'graficos' => $graficos->forUser($user, $resumen),
        ]);
    }

    #[Route('/api/user/theme', name: 'app_user_theme_save', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function saveTheme(
        Request $request,
        #[MapRequestPayload] ThemeConfigDto $theme,
        EntityManagerInterface $em,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('user-theme', $request->headers->get('X-CSRF-TOKEN'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $config = $user->getThemeConfig() ?? [];
        $user->setThemeConfig(array_replace($config, $theme->toArray()));

        $em->flush();

        return $this->json(['status' => 'ok']);
    }

    #[Route('/api/user/privacidad', name: 'app_user_privacy_save', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function savePrivacy(
        Request $request,
        #[MapRequestPayload] PrivacyConfigDto $privacy,
        EntityManagerInterface $em,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('user-privacy', $request->headers->get('X-CSRF-TOKEN'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $config = $user->getThemeConfig() ?? [];
        $config['ocultar_montos'] = $privacy->ocultar;
        $user->setThemeConfig($config);

        $em->flush();

        return $this->json(['status' => 'ok', 'ocultar' => $privacy->ocultar]);
    }

    #[Route('/api/user/theme/random', name: 'app_user_theme_random', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function randomTheme(): JsonResponse
    {
        return $this->json(ThemeCatalog::random(), Response::HTTP_OK, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    #[Route('/api/user/theme/presets', name: 'app_user_theme_preset_add', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function addThemePreset(
        Request $request,
        #[MapRequestPayload] ThemePresetDto $preset,
        EntityManagerInterface $em,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('user-theme', $request->headers->get('X-CSRF-TOKEN'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $config = $user->getThemeConfig() ?? [];
        $saved = $config['saved'] ?? [];
        if (!\is_array($saved)) {
            $saved = [];
        }

        $id = bin2hex(random_bytes(6));
        $saved[] = [
            'id' => $id,
            'name' => trim($preset->name),
            'config' => $preset->config->toArray(),
            'createdAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ];

        // Tope prudencial: evita que el JSON crezca sin límite.
        if (\count($saved) > 12) {
            $saved = \array_slice($saved, -12);
        }

        // Guardar una combinación también la deja aplicada: el usuario no ve
        // cómo la apariencia vuelve a la anterior al recargar la página.
        $config = array_replace($config, $preset->config->toArray());
        $config['saved'] = $saved;
        $user->setThemeConfig($config);
        $em->flush();

        return $this->json(['status' => 'ok', 'id' => $id], Response::HTTP_CREATED);
    }

    #[Route('/api/user/theme/presets/{id}', name: 'app_user_theme_preset_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_USER')]
    public function deleteThemePreset(
        string $id,
        Request $request,
        EntityManagerInterface $em,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('user-theme', $request->headers->get('X-CSRF-TOKEN'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $config = $user->getThemeConfig() ?? [];
        $saved = $config['saved'] ?? [];
        if (!\is_array($saved)) {
            $saved = [];
        }

        $remaining = array_values(array_filter(
            $saved,
            static fn (mixed $item): bool => !\is_array($item) || ($item['id'] ?? null) !== $id,
        ));

        if (\count($remaining) === \count($saved)) {
            throw $this->createNotFoundException('La configuración guardada no existe.');
        }

        $config['saved'] = $remaining;
        $user->setThemeConfig($config);
        $em->flush();

        return $this->json(['status' => 'ok']);
    }
}
