<?php

namespace App\Service\Tontine;

use App\Repository\ParametreSystemeRepository;

class ParametreService
{
    /** @var array<string, string> */
    private array $cache = [];

    public function __construct(
        private readonly ParametreSystemeRepository $parametreRepository
    ) {}

    /**
     * Récupère un paramètre par son code (ex: TON.MONTANT_PART).
     * Si $default est null et que le paramètre est absent, lève une exception.
     */
    public function get(string $code, mixed $default = null): string
    {
        if (array_key_exists($code, $this->cache)) {
            return $this->cache[$code];
        }

        $parametre = $this->parametreRepository->findOneBy(['code' => $code]);

        if ($parametre !== null) {
            return $this->cache[$code] = $parametre->getValeur();
        }

        if ($default !== null) {
            return $this->cache[$code] = (string) $default;
        }

        throw new \RuntimeException(sprintf('Paramètre système introuvable : "%s".', $code));
    }

    public function getInt(string $code, ?int $default = null): int
    {
        return (int) $this->get($code, $default);
    }

    public function getDecimal(string $code, ?string $default = null): string
    {
        return number_format((float) $this->get($code, $default), 2, '.', '');
    }
}