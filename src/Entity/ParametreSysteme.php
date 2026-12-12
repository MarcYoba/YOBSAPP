<?php

namespace App\Entity;

use App\Repository\ParametreSystemeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParametreSystemeRepository::class)]
#[ORM\Table(name: 'parametre_systeme')]
#[ORM\UniqueConstraint(name: 'uniq_parametre_code', columns: ['code'])]
class ParametreSysteme
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $code;

    #[ORM\Column(length: 255)]
    private string $valeur;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }

    public function getValeur(): string { return $this->valeur; }
    public function setValeur(string $valeur): self { $this->valeur = $valeur; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }
}
