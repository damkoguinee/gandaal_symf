<?php

namespace App\Service;

use App\Repository\ConfigFormuleMoyenneRepository;

class FonctionService
{
    private array $months = [
        1 => 'Janvier',
        2 => 'Février',
        3 => 'Mars',
        4 => 'Avril',
        5 => 'Mai',
        6 => 'Juin',
        7 => 'Juillet',
        8 => 'Août',
        9 => 'Septembre',
        10 => 'Octobre',
        11 => 'Novembre',
        12 => 'Décembre',
    ];

    public function getMoisEnFrancais(\DateTime $date): string
    {
        return $this->months[$date->format('n')];
    }

    public function getCoefMoyenne(ConfigFormuleMoyenneRepository $formuleMoyenneRep, $promo, int $coefMatiere): int
    {
        $formule = $formuleMoyenneRep->findOneBy([
            'promo' => $promo, 
            'etat' => 'actif'
        ]);

        if (!$formule) {
            return 2; // Si aucune formule n'est trouvée, renvoyer 1
        }

        return ($formule->getId() == 1) ? 2 : $coefMatiere;
    }

    public function getPeriodeScolaire(int $moisSelectionne): string
    {
        $moisActuel = (int) date("m");
        $anneeActuelle = (int) date("Y");

        // Si on est en janvier-août et on sélectionne septembre à décembre
        if ($moisActuel <= 8 && $moisSelectionne >= 9) {
            $annee = $anneeActuelle - 1;
        } else {
            $annee = $anneeActuelle;
        }

        return $annee . '-' . str_pad($moisSelectionne, 2, '0', STR_PAD_LEFT) . '-01';
    }

}