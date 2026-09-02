<?php
namespace App\Service;

use App\Entity\PaiementEleve;
use App\Repository\ConfigCaisseRepository;
use App\Repository\FraisScolariteRepository;
use App\Repository\FraisInscriptionRepository;
use App\Repository\PaiementEleveRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Twig\Environment;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

class RecuPaiementService
{
    private Environment $twig;
    private ConfigCaisseRepository $caisseRep;
    private FraisScolariteRepository $fraisScolRep;
    private FraisInscriptionRepository $fraisInsRep;
    private PaiementEleveRepository $paiementRep;
    private RequestStack $requestStack;
    private string $projectDir;

    public function __construct(
        Environment $twig,
        ConfigCaisseRepository $caisseRep,
        FraisScolariteRepository $fraisScolRep,
        FraisInscriptionRepository $fraisInsRep,
        PaiementEleveRepository $paiementRep,
        RequestStack $requestStack,
        #[Autowire('%kernel.project_dir%')] string $projectDir
    ) {
        $this->twig = $twig;
        $this->caisseRep = $caisseRep;
        $this->fraisScolRep = $fraisScolRep;
        $this->fraisInsRep = $fraisInsRep;
        $this->paiementRep = $paiementRep;
        $this->requestStack = $requestStack;
        $this->projectDir = $projectDir;
    }

    private function buildPdfContent(PaiementEleve $paiementEleve, bool $forEmail = false): array
    {
        $session = $this->requestStack->getSession();

        $etablissement = $paiementEleve->getInscription()->getEleve()->getEtablissement();
        $logoBase64 = base64_encode(file_get_contents($this->projectDir.'/public/images/config/'.$etablissement->getEntreprise()->getLogo()));
        $symboleBase64 = base64_encode(file_get_contents($this->projectDir.'/public/images/config/symbole.png'));
        $ministereBase64 = base64_encode(file_get_contents($this->projectDir.'/public/images/config/ministere.jpg'));

        $paiementsParReference = $this->paiementRep->paiementEleveParReference($paiementEleve->getReference());
        $groupedPaiements = [];
        $cumulTotalPaye = 0;
        $cumulResteAnnuel = 0;

        foreach ($paiementsParReference as $paiement) {
            $cumulPaiement = $this->paiementRep->cumulPaiementEleve($paiement->getInscription(), $session->get('promo'));
            $remiseIns = $paiement->getInscription()->getRemiseInscription() ?: 0;
            $remiseScolarite = $paiement->getInscription()->getRemiseScolarite() ?: 0;

            $totalScolarite = $this->fraisScolRep->montantTotalFraisScolariteParFormation(
                $paiement->getInscription()->getClasse()->getFormation(),
                $session->get('promo')
            );
            $totalScolarite *= (1 - ($remiseScolarite / 100));

            $cursus = $paiement->getInscription()->getClasse()->getFormation()->getCursus();
            $fraisIns = $this->fraisInsRep->findOneBy([
                'cursus' => $cursus,
                'description' => $paiement->getInscription()->getType(),
                'promo' => $session->get('promo')
            ]);

            $fraisInscription = $fraisIns->getMontant() * (1 - ($remiseIns / 100));
            $scolarite_annuel = $totalScolarite + $fraisInscription;
            $resteAnnuel = $scolarite_annuel - $cumulPaiement;

            $inscriptionId = $paiement->getInscription()->getId();
            if (!isset($groupedPaiements[$inscriptionId])) {
                $groupedPaiements[$inscriptionId] = [
                    'inscription' => $paiement->getInscription(),
                    'paiements' => [],
                    'cumulPaiement' => $cumulPaiement,
                    'resteAnnuel' => $resteAnnuel,
                ];
                $cumulResteAnnuel += $resteAnnuel;
            }
            $groupedPaiements[$inscriptionId]['paiements'][] = $paiement;
            $cumulTotalPaye += $paiement->getMontant();
        }

        // Choix du template selon le contexte
        $template = $forEmail ? 
            'gandaal/administration/comptabilite/pdf/recu_paiement_auto.html.twig' :
            'gandaal/administration/comptabilite/pdf/recu_paiement.html.twig';

        $html = $this->twig->render($template, [
            'logoPath' => $logoBase64,
            'symbolePath' => $symboleBase64,
            'ministerePath' => $ministereBase64,
            'etablissement' => $etablissement,
            'caisses' => $this->caisseRep->findBy(['etablissement' => $etablissement, 'type' => 'banque', 'document' => 'actif']),
            'paiementEleve' => $paiementEleve,
            'groupedPaiements' => $groupedPaiements,
            'cumulTotalPaye' => $cumulTotalPaye,
            'cumulResteAnnuel' => $cumulResteAnnuel
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $fileName = 'recu_paiement_'.$paiementEleve->getInscription()->getEleve()->getMatricule().'_'.date("Ymd_His").'.pdf';

        return [
            'content' => $dompdf->output(),
            'fileName' => $fileName
        ];
    }

    public function generateResponse(PaiementEleve $paiementEleve): Response
    {
        $pdf = $this->buildPdfContent($paiementEleve, false);

        return new Response($pdf['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf['fileName'].'"',
        ]);
    }

    public function generateUploadedFile(PaiementEleve $paiementEleve): UploadedFile
    {
        $pdf = $this->buildPdfContent($paiementEleve, true);

        $tempFilePath = sys_get_temp_dir().'/'.$pdf['fileName'];
        file_put_contents($tempFilePath, $pdf['content']);

        return new UploadedFile(
            $tempFilePath,
            $pdf['fileName'],
            'application/pdf',
            null,
            true
        );
    }
}
