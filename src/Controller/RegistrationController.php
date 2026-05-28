<?php

namespace App\Controller;

use App\Entity\Registration;
use App\Form\RegistrationType;
use App\Repository\SummitRepository;
use App\Service\PdfTicketService;
use App\Service\RegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    public function __construct(
        private SummitRepository $summitRepository,
        private RegistrationService $registrationService,
        private PdfTicketService $pdfTicketService,
    ) {}

    #[Route('/', name: 'app_home')]
    public function index(Request $request): Response
    {
        $summit = $this->summitRepository->findActiveSummit();

        $registration = new Registration();
        $form = $this->createForm(RegistrationType::class, $registration);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$summit) {
                $this->addFlash('danger', 'No active summit found. Registration is currently closed.');
                return $this->redirectToRoute('app_home');
            }

            $result = $this->registrationService->register($summit, $registration);

            if ($result['success']) {
                return $this->redirectToRoute('app_registration_success', [
                    'ticket' => $registration->getTicketNumber(),
                ]);
            } else {
                $this->addFlash('danger', $result['message']);
            }
        }

        return $this->render('registration/index.html.twig', [
            'summit' => $summit,
            'form' => $form,
        ]);
    }

    #[Route('/registration/success/{ticket}', name: 'app_registration_success')]
    public function success(string $ticket, \App\Repository\RegistrationRepository $repo): Response
    {
        $registration = $repo->findByTicketNumber($ticket);
        if (!$registration) {
            throw $this->createNotFoundException('Registration not found.');
        }

        return $this->render('registration/success.html.twig', [
            'registration' => $registration,
        ]);
    }

    #[Route('/registration/ticket/{ticket}/download', name: 'app_ticket_download')]
    public function downloadTicket(string $ticket, \App\Repository\RegistrationRepository $repo): Response
    {
        $registration = $repo->findByTicketNumber($ticket);
        if (!$registration) {
            throw $this->createNotFoundException('Registration not found.');
        }

        $html = $this->pdfTicketService->generateTicketHtml($registration);

        return new Response($html, 200, [
            'Content-Type' => 'text/html',
        ]);
    }

    // AJAX: check remaining spots
    #[Route('/api/capacity', name: 'api_capacity', methods: ['GET'])]
    public function apiCapacity(): JsonResponse
    {
        $summit = $this->summitRepository->findActiveSummit();
        if (!$summit) {
            return $this->json(['available' => false, 'remaining' => 0]);
        }

        return $this->json([
            'available' => $summit->hasAvailableSpots(),
            'remaining' => $summit->getRemainingCapacity(),
            'capacity' => $summit->getCapacity(),
            'registered' => $summit->getConfirmedRegistrationsCount(),
        ]);
    }
}
