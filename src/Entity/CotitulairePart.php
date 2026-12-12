<?php

namespace App\Entity;

use App\Repository\CotitulairePartRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;

#[ORM\Entity(repositoryClass: CotitulairePartRepository::class)]
#[ORM\Table(name: 'cotitulaire_part')]
class CotitulairePart
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'cotitulaires')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PartTontine $partTontine;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Membre $membre;

    /** Quote-part en pourcentage ou fraction décimale (ex: 50.00 pour 50%) */
    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $quotePartPourcent;

    #[ORM\Column]
    private bool $estPorteur = false;

    public function getId(): ?int { return $this->id; }

    public function getPartTontine(): PartTontine { return $this->partTontine; }
    public function setPartTontine(PartTontine $partTontine): self { $this->partTontine = $partTontine; return $this; }

    public function getMembre(): Membre { return $this->membre; }
    public function setMembre(Membre $membre): self { $this->membre = $membre; return $this; }

    public function getQuotePartPourcent(): string { return $this->quotePartPourcent; }
    public function setQuotePartPourcent(string $quotePartPourcent): self { $this->quotePartPourcent = $quotePartPourcent; return $this; }

    public function isEstPorteur(): bool { return $this->estPorteur; }
    public function setEstPorteur(bool $estPorteur): self { $this->estPorteur = $estPorteur; return $this; }
}
