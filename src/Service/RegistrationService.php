<?php

namespace App\Service;

use App\Entity\Registration;
use App\Entity\Summit;
use App\Repository\RegistrationRepository;
use Doctrine\ORM\EntityManagerInterface;

class RegistrationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private RegistrationRepository $registrationRepository,
    ) {}

    /**
     * Register a guest for a summit, checking capacity.
     * Returns ['success' => true/false, 'message' => '...', 'registration' => Registration|null]
     */
    public function register(Summit $summit, Registration $registration): array
    {
        if (!$summit->isActive()) {
            return ['success' => false, 'message' => 'This summit is not currently accepting registrations.', 'registration' => null];
        }

        if (!$summit->hasAvailableSpots()) {
            return ['success' => false, 'message' => 'Sorry, this summit is fully booked. No spots remaining.', 'registration' => null];
        }

        // Check for duplicate email
        $existing = $this->registrationRepository->findOneBy([
            'summit' => $summit,
            'email' => $registration->getEmail(),
            'status' => Registration::STATUS_CONFIRMED,
        ]);
        if ($existing) {
            return ['success' => false, 'message' => 'A registration with this email already exists for this summit.', 'registration' => null];
        }

        $registration->setSummit($summit);
        $registration->setStatus(Registration::STATUS_CONFIRMED);

        $this->em->persist($registration);
        $this->em->flush();

        return ['success' => true, 'message' => 'Registration successful!', 'registration' => $registration];
    }

    public function cancel(Registration $registration): void
    {
        $registration->setStatus(Registration::STATUS_CANCELLED);
        $this->em->flush();
    }

    public function update(Registration $registration): void
    {
        $registration->setUpdatedAt(new \DateTime());
        $this->em->flush();
    }

    public function delete(Registration $registration): void
    {
        $this->em->remove($registration);
        $this->em->flush();
    }
}
