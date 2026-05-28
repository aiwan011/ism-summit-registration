<?php

namespace App\Controller;

use App\Entity\Registration;
use App\Entity\Summit;
use App\Form\RegistrationType;
use App\Form\SummitType;
use App\Repository\RegistrationRepository;
use App\Repository\SummitRepository;
use App\Service\ExcelExportService;
use App\Service\PdfTicketService;
use App\Service\RegistrationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private SummitRepository $summitRepository,
        private RegistrationRepository $registrationRepository,
        private RegistrationService $registrationService,
        private ExcelExportService $excelExportService,
        private PdfTicketService $pdfTicketService,
    ) {}

    // ─── Dashboard ──────────────────────────────────────────────────
    #[Route('', name: 'admin_dashboard')]
    public function dashboard(): Response
    {
        $summits = $this->summitRepository->findAllOrderedByDate();
        $activeSummit = $this->summitRepository->findActiveSummit();

        $stats = [];
        foreach ($summits as $summit) {
            $stats[$summit->getId()] = [
                'confirmed' => $this->registrationRepository->countBySummitAndStatus($summit, Registration::STATUS_CONFIRMED),
                'cancelled' => $this->registrationRepository->countBySummitAndStatus($summit, Registration::STATUS_CANCELLED),
            ];
        }

        return $this->render('admin/dashboard.html.twig', [
            'summits' => $summits,
            'activeSummit' => $activeSummit,
            'stats' => $stats,
        ]);
    }

    // ─── Summit CRUD ─────────────────────────────────────────────────
    #[Route('/summits', name: 'admin_summit_list')]
    public function summitList(): Response
    {
        return $this->render('admin/summit/list.html.twig', [
            'summits' => $this->summitRepository->findAllOrderedByDate(),
        ]);
    }

    #[Route('/summits/new', name: 'admin_summit_new')]
    public function summitNew(Request $request): Response
    {
        $summit = new Summit();
        $form = $this->createForm(SummitType::class, $summit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($summit->isActive()) {
                $this->deactivateAllSummits();
            }
            $this->em->persist($summit);
            $this->em->flush();
            $this->addFlash('success', 'Summit created successfully.');
            return $this->redirectToRoute('admin_summit_list');
        }

        return $this->render('admin/summit/form.html.twig', ['form' => $form, 'summit' => $summit, 'isNew' => true]);
    }

    #[Route('/summits/{id}/edit', name: 'admin_summit_edit')]
    public function summitEdit(Summit $summit, Request $request): Response
    {
        $form = $this->createForm(SummitType::class, $summit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($summit->isActive()) {
                $this->deactivateAllSummits($summit);
            }
            $this->em->flush();
            $this->addFlash('success', 'Summit updated.');
            return $this->redirectToRoute('admin_summit_list');
        }

        return $this->render('admin/summit/form.html.twig', ['form' => $form, 'summit' => $summit, 'isNew' => false]);
    }

    #[Route('/summits/{id}/activate', name: 'admin_summit_activate', methods: ['POST'])]
    public function summitActivate(Summit $summit): Response
    {
        $this->deactivateAllSummits($summit);
        $summit->setIsActive(true);
        $this->em->flush();
        $this->addFlash('success', 'Summit "' . $summit->getTitle() . '" is now active.');
        return $this->redirectToRoute('admin_summit_list');
    }

    #[Route('/summits/{id}/delete', name: 'admin_summit_delete', methods: ['POST'])]
    public function summitDelete(Summit $summit, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete_summit_' . $summit->getId(), $request->request->get('_token'))) {
            $this->em->remove($summit);
            $this->em->flush();
            $this->addFlash('success', 'Summit deleted.');
        }
        return $this->redirectToRoute('admin_summit_list');
    }

    private function deactivateAllSummits(?Summit $except = null): void
    {
        $all = $this->summitRepository->findAll();
        foreach ($all as $s) {
            if ($except && $s->getId() === $except->getId()) continue;
            $s->setIsActive(false);
        }
    }

    // ─── Registrations ───────────────────────────────────────────────
    #[Route('/summits/{id}/registrations', name: 'admin_registrations')]
    public function registrations(Summit $summit, Request $request): Response
    {
        $sort = $request->query->get('sort', 'registeredAt');
        $dir = $request->query->get('dir', 'DESC');
        $registrations = $this->registrationRepository->findBySummitSorted($summit, $sort, $dir);

        return $this->render('admin/registration/list.html.twig', [
            'summit' => $summit,
            'registrations' => $registrations,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    #[Route('/registrations/{id}/edit', name: 'admin_registration_edit')]
    public function registrationEdit(Registration $registration, Request $request): Response
    {
        $form = $this->createForm(RegistrationType::class, $registration);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->registrationService->update($registration);
            $this->addFlash('success', 'Registration updated.');
            return $this->redirectToRoute('admin_registrations', ['id' => $registration->getSummit()->getId()]);
        }

        return $this->render('admin/registration/edit.html.twig', [
            'form' => $form,
            'registration' => $registration,
        ]);
    }

    #[Route('/registrations/{id}/cancel', name: 'admin_registration_cancel', methods: ['POST'])]
    public function registrationCancel(Registration $registration): Response
    {
        $summitId = $registration->getSummit()->getId();
        $this->registrationService->cancel($registration);
        $this->addFlash('warning', 'Registration cancelled: ' . $registration->getFullName());
        return $this->redirectToRoute('admin_registrations', ['id' => $summitId]);
    }

    #[Route('/registrations/{id}/delete', name: 'admin_registration_delete', methods: ['POST'])]
    public function registrationDelete(Registration $registration, Request $request): Response
    {
        $summitId = $registration->getSummit()->getId();
        if ($this->isCsrfTokenValid('delete_reg_' . $registration->getId(), $request->request->get('_token'))) {
            $this->registrationService->delete($registration);
            $this->addFlash('success', 'Registration deleted.');
        }
        return $this->redirectToRoute('admin_registrations', ['id' => $summitId]);
    }

    #[Route('/summits/{id}/export', name: 'admin_export_excel')]
    public function exportExcel(Summit $summit): Response
    {
        return $this->excelExportService->exportRegistrations($summit);
    }

    // ─── Ticket PDF view ─────────────────────────────────────────────
    #[Route('/registrations/{id}/ticket', name: 'admin_ticket_view')]
    public function ticketView(Registration $registration): Response
    {
        $html = $this->pdfTicketService->generateTicketHtml($registration);
        return new Response($html, 200, ['Content-Type' => 'text/html']);
    }
}
