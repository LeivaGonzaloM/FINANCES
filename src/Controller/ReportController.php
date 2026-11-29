<?php

namespace App\Controller;

use App\Dto\ReportCriteria;
use App\Form\ReportType;
use App\Service\ReportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ReportController extends AbstractController
{
    #[Route('/reportes', name: 'app_reports', methods: ['GET', 'POST'])]
    public function index(Request $request, ReportService $reports): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $form = $this->createForm(ReportType::class, new ReportCriteria(), [
            'action' => $this->generateUrl('app_reports'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ReportCriteria $criteria */
            $criteria = $form->getData();

            return $reports->export($user, $criteria);
        }

        return $this->render('app/reports/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
