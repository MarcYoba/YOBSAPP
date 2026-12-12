<?php

namespace App\Entity;

use App\Repository\AuditLogRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;

#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
#[ORM\Table(name: 'audit_log')]
#[ORM\Index(name: 'idx_audit_action_entity', columns: ['action', 'entity_id'])]
class AuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $action;

    #[ORM\Column(nullable: true)]
    private ?int $entityId;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    private array $context = [];

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $auteur = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(string $action, ?int $entityId = null, array $context = [], ?string $auteur = null)
    {
        $this->action = $action;
        $this->entityId = $entityId;
        $this->context = $context;
        $this->auteur = $auteur;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getAction(): string { return $this->action; }
    public function getEntityId(): ?int { return $this->entityId; }
    /** @return array<string, mixed> */
    public function getContext(): array { return $this->context; }
    public function getAuteur(): ?string { return $this->auteur; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
