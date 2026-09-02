<?php

namespace App\Service;

use App\Entity\Cursus;
use App\Repository\ConfigAppreciationRepository;

class AppreciationResolver
{
    public function __construct(
        private ConfigAppreciationRepository $configRepo
    ){}

    /**
     * Retourne la mention d'appréciation selon note + cursus
     */
    public function resolve(float $note, ?Cursus $cursus): string
    {
        if (!$cursus) {
            return '';
        }

        $nomCursus = strtolower($cursus->getNom());

        // ===============================
        // PRIMAIRE / MATERNELLE / CRECHE
        // ===============================
        if (in_array($nomCursus, ['crèche','maternelle','primaire'])) {
            return $this->resolveWithConfig($note, $cursus)
                ?? $this->fallbackPrimaire($note);
        }

        // ===============================
        // COLLÈGE / LYCÉE
        // ===============================
        if (in_array($nomCursus, ['collège','lycée'])) {
            return $this->resolveWithConfig($note, $cursus)
                ?? $this->fallbackCollegeLycee($note);
        }

        return '';
    }

    /* =====================================================
     * Recherche via ConfigAppreciation (BDD)
     * ===================================================== */
    private function resolveWithConfig(float $note, Cursus $cursus): ?string
    {
        $configs = $this->configRepo
            ->findAllOrderedByCursusAndMin($cursus);

        foreach ($configs as $config) {
            if ($note >= $config->getMin() && $note <= $config->getMax()) {
                return $config->getMention();
            }
        }

        return null;
    }

    /* =====================================================
     * FALLBACK PRIMAIRE
     * ===================================================== */
    private function fallbackPrimaire(float $note): string
    {
        if ($note == 0) return '';
        if ($note < 5)  return 'Insuffisant';
        if ($note < 6)  return 'Passable';
        if ($note < 8)  return 'Assez-Bien';
        if ($note < 10) return 'Bien';
        return 'Très-Bien';
    }

    /* =====================================================
     * FALLBACK COLLÈGE / LYCÉE (TON BARÈME)
     * ===================================================== */
    private function fallbackCollegeLycee(float $note): string
    {
        if ($note == 0) {
            return '';
        } elseif ($note >= 0 && $note <= 5) {
            return 'Faible';
        } elseif ($note > 5 && $note < 10) {
            return 'Insuffisant';
        } elseif ($note >= 10 && $note < 11) {
            return 'Passable';
        } elseif ($note >= 11 && $note < 14) {
            return 'Assez-Bien';
        } elseif ($note >= 14 && $note < 16) {
            return 'Bien';
        } else {
            return 'Très-Bien';
        }
    }
}
