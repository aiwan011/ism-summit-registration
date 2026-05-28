<?php

namespace App\Repository;

use App\Entity\Registration;
use App\Entity\Summit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class RegistrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Registration::class);
    }

    public function findBySummitSorted(Summit $summit, string $sortField = 'registeredAt', string $sortDir = 'DESC'): array
    {
        $allowedFields = ['lastName', 'firstName', 'email', 'company', 'registeredAt', 'status', 'mealPreference'];
        if (!in_array($sortField, $allowedFields)) {
            $sortField = 'registeredAt';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        return $this->createQueryBuilder('r')
            ->andWhere('r.summit = :summit')
            ->setParameter('summit', $summit)
            ->orderBy('r.' . $sortField, $sortDir)
            ->getQuery()
            ->getResult();
    }

    public function findByTicketNumber(string $ticketNumber): ?Registration
    {
        return $this->findOneBy(['ticketNumber' => $ticketNumber]);
    }

    public function countBySummitAndStatus(Summit $summit, string $status): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.summit = :summit')
            ->andWhere('r.status = :status')
            ->setParameter('summit', $summit)
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
