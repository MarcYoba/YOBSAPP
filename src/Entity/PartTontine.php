<?php

namespace App\Entity;

use App\Repository\PartTontineRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PartTontineRepository::class)]
#[ORM\Table(name: 'part_tontine')]
class PartTontine
{
    public const STATUT_ACTIVE = 'ACTIVE';
    public const STATUT_SERVIE = 'SERVIE';
    public const STATUT_SUSPENDUE = 'SUSPENDUE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'parts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private TontineCycle $cycle;

    /** Membre porteur / titulaire principal (RG-TON-05 quinquies) */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Membre $membrePorteur;

    /** Nombre de parts souscrites (ex: 1.00, 0.50, 0.25 — pas de 0.25, RG-TON-05 bis) */
    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $nombreParts;

    /** Équivalent-parts calculé en indivision (RG-TON-04 bis) */
    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $equivalentParts;

    /** Indique si la part est en indivision / cotitularité (RG-TON-04) */
    #[ORM\Column]
    private bool $estIndivision = false;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_ACTIVE;

    #[ORM\Column]
    private bool $estServie = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $servieLe = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, CotitulairePart> */
    #[ORM\OneToMany(mappedBy: 'partTontine', targetEntity: CotitulairePart::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $cotitulaires;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->cotitulaires = new ArrayCollection();
    }

    public function getMontantCotisationSeance(): string
    {
        return bcmul($this->nombreParts, $this->cycle->getMontantPart(), 2);
    }

    public function getMontantLotBrut(): string
    {
        return bcmul($this->nombreParts, $this->cycle->getMontantLotBrutUnitaire(), 2);
    }

    public function getPlafondEncherePart(): string
    {
        $partsEntieres = (string) floor((float) $this->nombreParts);

        return bcmul($partsEntieres, $this->cycle->getEncherePlafondPart(), 2);
    }

    public function getId(): ?int { return $this->id; }

    public function getCycle(): TontineCycle { return $this->cycle; }
    public function setCycle(TontineCycle $cycle): self { $this->cycle = $cycle; return $this; }

    public function getMembrePorteur(): Membre { return $this->membrePorteur; }
    public function setMembrePorteur(Membre $membrePorteur): self { $this->membrePorteur = $membrePorteur; return $this; }

    public function getNombreParts(): string { return $this->nombreParts; }
    public function setNombreParts(string $nombreParts): self { $this->nombreParts = $nombreParts; return $this; }

    public function getEquivalentParts(): string { return $this->equivalentParts; }
    public function setEquivalentParts(string $equivalentParts): self { $this->equivalentParts = $equivalentParts; return $this; }

    public function isEstIndivision(): bool { return $this->estIndivision; }
    public function setEstIndivision(bool $estIndivision): self { $this->estIndivision = $estIndivision; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function isEstServie(): bool { return $this->estServie; }
    public function setEstServie(bool $estServie): self
    {
        $this->estServie = $estServie;
        if ($estServie) {
            $this->statut = self::STATUT_SERVIE;
            $this->servieLe = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getServieLe(): ?\DateTimeImmutable { return $this->servieLe; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    /** @return Collection<int, CotitulairePart> */
    public function getCotitulaires(): Collection { return $this->cotitulaires; }

    public function addCotitulaire(CotitulairePart $cotitulaire): self
    {
        if (!$this->cotitulaires->contains($cotitulaire)) {
            $this->cotitulaires->add($cotitulaire);
            $cotitulaire->setPartTontine($this);
        }
        return $this;
    }
}
