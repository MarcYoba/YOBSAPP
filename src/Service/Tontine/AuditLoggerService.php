<?php

namespace App\Service\Tontine;

use App\Entity\AuditLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class AuditLoggerService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ?Security $security = null
    ) {}

    /**
     * Enregistre une trace d'audit immuable (RG-SEA-02).
     *
     * @param array<string, mixed> $context
     */
    public function log(string $action, ?int $entityId = null, array $context = [], bool $flush = true): void
    {
        $auteur = $this->security?->getUser()?->getUserIdentifier();

        $auditLog = new AuditLog($action, $entityId, $context, $auteur);
        $this->em->persist($auditLog);

        if ($flush) {
            $this->em->flush();
        }
    }
}