<?php

namespace App\Command;

use App\Entity\SmsEnvoyes;
use App\Repository\ClasseRepartitionRepository;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use App\Repository\ConfigurationSmsRepository;
use App\Repository\EleveRepository;
use App\Repository\MouvementCollaborateurRepository;
use App\Repository\EntrepriseRepository;
use App\Repository\FraisScolariteRepository;
use App\Repository\InscriptionRepository;
use App\Repository\PaiementEleveRepository;
use App\Repository\TranchePaiementRepository;
use App\Service\LogicielService;
use App\Service\OrangeSmsService;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

#[AsCommand(
    name: 'app:send-retard-paiement-sms',
    description: 'Envoie des SMS aux élèves en retard de paiement chaque minuit.',
)]
class AppSendRetardPaiementEleveSmsCommand extends Command
{
    private EntityManagerInterface $em;
    private LogicielService $logicielService;
    private OrangeSmsService $smsService;
    private ConfigurationSmsRepository $configSmsRep;
    private EntrepriseRepository $entrepriseRep;
    private PaiementEleveRepository $paiementRep;
    private InscriptionRepository $inscriptionRep;
    private TranchePaiementRepository $tranchePaieRep;
    private FraisScolariteRepository $fraisScolRep;
    private ClasseRepartitionRepository $classeRep;
    private EleveRepository $eleveRep;

    public function __construct(
        EntityManagerInterface $em,
        LogicielService $logicielService, 
        OrangeSmsService $smsService,
        ConfigurationSmsRepository $configSmsRep,  
        EntrepriseRepository $entrepriseRep,
        PaiementEleveRepository $paiementRep,
        InscriptionRepository $inscriptionRep,
        TranchePaiementRepository $tranchePaieRep,
        FraisScolariteRepository $fraisScolRep,
        ClasseRepartitionRepository $classeRep,
        EleveRepository $eleveRep,
    ) {
        parent::__construct();
        $this->em = $em;
        $this->logicielService = $logicielService;
        $this->smsService = $smsService;
        $this->configSmsRep = $configSmsRep;
        $this->entrepriseRep = $entrepriseRep;
        $this->paiementRep = $paiementRep;
        $this->inscriptionRep = $inscriptionRep;
        $this->tranchePaieRep = $tranchePaieRep;
        $this->fraisScolRep = $fraisScolRep;
        $this->classeRep = $classeRep;
        $this->eleveRep = $eleveRep;
    }
    

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Démarrage de l\'envoi des SMS aux élèves en retard de paiement...');

        if (!$this->logicielService->estConnecteInternet()) {
            $output->writeln('<error>Pas de connexion Internet. Arrêt du processus.</error>');
            return Command::FAILURE;
        }

        $etat_notification = $this->configSmsRep->findOneBy(['nom' => 'relance paiement', 'etat' => 'actif']);
        if (!$etat_notification) {
            $output->writeln('<comment>Notifications désactivées.</comment>');
            return Command::SUCCESS;
        }

        $entreprise = $this->entrepriseRep->findOneBy([]);
        if (!$entreprise) {
            $output->writeln('<error>Entreprise non configurée.</error>');
            return Command::FAILURE;
        }

        // 🔹 Construire la liste des élèves à relancer (même logique que ton PDF)
        $elevesRelances = [];
        $inscriptions = $this->inscriptionRep->listeDesElevesInscritActifParPromoParEtablissement(
            2026, 1,
            null, 
            1, 
            20000
        );

        foreach ($inscriptions['data'] as $inscription) {
            $cumulPaiements = $this->paiementRep->cumulPaiementEleveGroupeParType($inscription, 2026);
            $remiseScolarite = $inscription->getRemiseScolarite() ?? 0;

            $frais_tranche = $this->fraisScolRep->findBy([
                'formation' => $inscription->getClasse()->getFormation(),
                'promo' => 2026
            ]);

            $reste_scolarite_tranche = $this->paiementRep->resteScolariteEleveParDatelimite(
                $inscription, 2026, $frais_tranche, $remiseScolarite/100
            );

            if ($reste_scolarite_tranche) {
                $elevesRelances[] = [
                    'inscription' => $inscription,
                    'frais_tranche' => $frais_tranche,
                    'restes' => $reste_scolarite_tranche,
                    'paiements_tranche' => [] // tu peux mettre les cumuls si besoin
                ];
            }
        }

        // 🔹 Vérifier forfait SMS
        $smsPrev = count($elevesRelances);
        if (!$this->logicielService->verifierForfaitMultipleDisponible($smsPrev)) {
            $output->writeln('<error>Forfait SMS insuffisant pour relancer tous les élèves.</error>');
            return Command::FAILURE;
        }

        $batchSize = 1500;
        $delay = 2;
        $comptesChunks = array_chunk($elevesRelances, $batchSize);

        foreach ($comptesChunks as $chunk) {
            foreach ($chunk as $compte) {
                $inscription = $compte['inscription'];
                $eleve = $inscription->getEleve();
                $classe = $inscription->getClasse();
                $restes = $compte['restes'];
                $frais_tranche = $compte['frais_tranche'];

                $responsables = $eleve->getFiliations(); // tous les parents

                foreach ($responsables as $responsable) {
                    $telephone = $this->logicielService->normaliserTelephone($responsable->getTelephone());
                    if (!$telephone || strlen($telephone) < 9) continue;

                    // 🔹 Construction du SMS
                    $message  = "Chers Parents,\n";
                    $message .= "Sauf erreur de notre part, votre enfant "
                            . ucwords(strtolower($eleve->getPrenom())) . " "
                            . strtoupper($eleve->getNom())
                            . " (Matricule: " . $eleve->getMatricule() . "), "
                            . "né le " . $eleve->getDateNaissance()->format('d/m/Y')
                            . ", en " . $classe->getNom()
                            . " a des frais impayés.\n\n";

                    $message .= "Tranche(s) impayée(s):\n";
                    $totalReste = 0;
                    $nbTranches = 0;

                    foreach ($restes as $tranche_nom => $reste) {
                        $nbTranches++;
                        $totalReste += $reste; // 🔹 cumul
                        foreach ($frais_tranche as $frais) {
                            if ($frais->getTranche()->getNom() === $tranche_nom) {
                                $dateLimite = $frais->getDateLimite() ? $frais->getDateLimite()->format('d/m/Y') : '';
                                $message .= "- " . $tranche_nom . " : reste " 
                                        . number_format($reste, 0, ',', ' ') . " GNF";
                                if ($dateLimite) {
                                    $message .= " (date limite le " . $dateLimite . ")";
                                }
                                $message .= "\n";
                            }
                        }
                    }

                    // 🔹 Afficher le cumul uniquement si plusieurs tranches
                    if ($nbTranches > 1) {
                        $message .= "\nReste total dû : " . number_format($totalReste, 0, ',', ' ') . " GNF\n";
                    }

                    $message .= "\nMerci de régulariser.\nCordialement, " . $entreprise->getNom();
                    // 🔹 Envoi du SMS
                    $response = $this->smsService->sendSms(
                        $telephone,
                        'tel:+2240000', // numéro expéditeur
                        $message,
                        $entreprise->getNom()
                    );

                    if (isset($response['outboundSMSMessageRequest']['resourceURL'])) {
                        $sms = new SmsEnvoyes();
                        $sms->setDestinataire($telephone)
                            ->setMessage($message)
                            ->setCommentaire("Relance paiement élève matricule ".$eleve->getMatricule())
                            ->setDateEnvoie(new \DateTime())
                            ->setForfait($this->logicielService->verifierForfaitDisponible());
                        $this->em->persist($sms);
                    }
                }
            }

            $this->em->flush();
            sleep($delay);
        }

        $output->writeln('<info>Envoi des SMS terminé.</info>');
        return Command::SUCCESS;
    }
}
