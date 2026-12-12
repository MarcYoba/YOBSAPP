<?php

namespace App\Entity;

use App\Repository\TontineCycleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: TontineCycleRepository::class)]
#[ORM\Table(name: 'tontine_cycle')]
class TontineCycle
{

    public const STATUT_BROUILLON = 'BROUILLON';
    public const STATUT_OUVERT = 'OUVERT';
    public const STATUT_CLOTURE = 'CLOTURE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $libelle;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_BROUILLON;

    /** Montant d'une part entière en FCFA (TON.MONTANT_PART) */
    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $montantPart;

    /** Durée en nombre de séances mensuelles (TON.DUREE_CYCLE, défaut 12) */
    #[ORM\Column]
    private int $dureeSeances = 12;

    /** Mise à prix minimale d'une enchère (TON.ENCHERE_MISE_A_PRIX) */
    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $enchereMiseAPrix;

    /** Plafond d'enchère par part entière (TON.ENCHERE_PLAFOND_PART) */
    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $encherePlafondPart;

    #[ORM\Column]
    private int $nbBeneficiairesCible = 1;

    #[ORM\Column]
    private int $nbBeneficiairesMax = 2;

    /** Cumul des parts souscrites (décimal par pas de 0.25) */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalPartsSouscrites = '0.00';

    /** Cumul des parts déjà attribuées */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalPartsServies = '0.00';

    /** Sous-compte Réserve tontine logé dans les Petits Lots (RG-TON-17) */
    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $soldeReserveTontine = '0.00';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateDebut;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateFinPrevue;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $ouvertLe = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $clotureLe = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(mappedBy: 'cycle', targetEntity: PartTontine::class, cascade: ['persist'])]
    private Collection $parts;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
       $this->parts = new ArrayCollection();
    }

    // --- Méthodes métier d'état ---

    public function isVerrouille(): bool
    {
        return $this->statut !== self::STATUT_BROUILLON;
    }

    public function getMontantLotBrutUnitaire(): string
    {
        return bcmul($this->montantPart, (string) $this->dureeSeances, 2);
    }

    public function getCotisationTotaleParSeance(): string
    {
        return bcmul($this->totalPartsSouscrites, $this->montantPart, 2);
    }

    public function getPartsRestantesAServir(): string
    {
        return bcsub($this->totalPartsSouscrites, $this->totalPartsServies, 2);
    }

    // --- Getters & Setters ---

    public function getId(): ?int { return $this->id; }

    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $libelle): self { $this->libelle = $libelle; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getMontantPart(): string { return $this->montantPart; }
    public function setMontantPart(string $montantPart): self
    {
        if ($this->isVerrouille()) {
            throw new \DomainException('RG-TON-02 : Le montant de la part est figé une fois le cycle ouvert.');
        }
        $this->montantPart = $montantPart;
        return $this;
    }

    public function getDureeSeances(): int { return $this->dureeSeances; }
    public function setDureeSeances(int $dureeSeances): self
    {
        if ($this->isVerrouille()) {
            throw new \DomainException('RG-TON-02 : La durée du cycle est figée une fois le cycle ouvert.');
        }
        $this->dureeSeances = $dureeSeances;
        return $this;
    }

    public function getEnchereMiseAPrix(): string { return $this->enchereMiseAPrix; }
    public function setEnchereMiseAPrix(string $enchereMiseAPrix): self { $this->enchereMiseAPrix = $enchereMiseAPrix; return $this; }

    public function getEncherePlafondPart(): string { return $this->encherePlafondPart; }
    public function setEncherePlafondPart(string $encherePlafondPart): self
    {
        if ($this->isVerrouille()) {
            throw new \DomainException('RG-TON-13 bis : Le plafond d’enchère par part est figé après ouverture.');
        }
        $this->encherePlafondPart = $encherePlafondPart;
        return $this;
    }

    public function getNbBeneficiairesCible(): int { return $this->nbBeneficiairesCible; }
    public function setNbBeneficiairesCible(int $nb): self { $this->nbBeneficiairesCible = $nb; return $this; }

    public function getNbBeneficiairesMax(): int { return $this->nbBeneficiairesMax; }
    public function setNbBeneficiairesMax(int $nb): self { $this->nbBeneficiairesMax = $nb; return $this; }

    public function getTotalPartsSouscrites(): string { return $this->totalPartsSouscrites; }
    public function setTotalPartsSouscrites(string $total): self { $this->totalPartsSouscrites = $total; return $this; }

    public function getTotalPartsServies(): string { return $this->totalPartsServies; }
    public function setTotalPartsServies(string $total): self { $this->totalPartsServies = $total; return $this; }

    public function getSoldeReserveTontine(): string { return $this->soldeReserveTontine; }
    public function setSoldeReserveTontine(string $solde): self { $this->soldeReserveTontine = $solde; return $this; }

    public function getDateDebut(): \DateTimeImmutable { return $this->dateDebut; }
    public function setDateDebut(\DateTimeImmutable $dateDebut): self { $this->dateDebut = $dateDebut; return $this; }

    public function getDateFinPrevue(): \DateTimeImmutable { return $this->dateFinPrevue; }
    public function setDateFinPrevue(\DateTimeImmutable $dateFinPrevue): self { $this->dateFinPrevue = $dateFinPrevue; return $this; }

    public function getOuvertLe(): ?\DateTimeImmutable { return $this->ouvertLe; }
    public function setOuvertLe(?\DateTimeImmutable $ouvertLe): self { $this->ouvertLe = $ouvertLe; return $this; }

    public function getClotureLe(): ?\DateTimeImmutable { return $this->clotureLe; }
    public function setClotureLe(?\DateTimeImmutable $clotureLe): self { $this->clotureLe = $clotureLe; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    /** @return Collection<int, PartTontine> */
    public function getParts(): Collection { return $this->parts; }
}
