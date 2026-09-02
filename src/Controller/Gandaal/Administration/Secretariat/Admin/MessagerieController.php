<?php

namespace App\Controller\Gandaal\Administration\Secretariat\Admin;


use App\Service\SmsService;
use Psr\Log\LoggerInterface;
use App\Entity\Etablissement;
use Symfony\Component\Mime\Email;
use App\Repository\CursusRepository;
use App\Repository\FormationRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\InscriptionRepository;
use App\Repository\PersonnelActifRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\ClasseRepartitionRepository;
use App\Service\EmailService;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/gandaal/administration/secretariat/admin/messagerie')]
class MessagerieController extends AbstractController
{
    #[Route('/{etablissement}', name: 'app_gandaal_administration_secretariat_admin_messagerie_index', methods: ['GET'])]
    public function index(Etablissement $etablissement): Response
    {
       
        return $this->render('gandaal/administration/secretariat/admin/messagerie/index.html.twig', [
            'etablissement' => $etablissement
        ]);
    }

   #[Route(
    '/new/{etablissement}',
    name: 'app_gandaal_administration_secretariat_admin_messagerie_new',
    methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        Etablissement $etablissement,
        CursusRepository $cursusRep,
        FormationRepository $formationRep,
        ClasseRepartitionRepository $classeRep,
        SessionInterface $session,
        EntityManagerInterface $em,
        InscriptionRepository $inscriptionRep,
        PersonnelActifRepository $personnelRep,
        SmsService $smsService,
    ): Response {
        $cursus = $cursusRep->findAll();
        $formations = $formationRep->findAll();
        $classes = $classeRep->findBy(['promo' => $session->get('promo')]);

        if ($request->isMethod('POST') && $request->get('destinataire') && $request->get('message')) {
            $destinataire = $request->get('destinataire');
            $message = $request->get('message');
            // On ajoute un footer avec le nom de l’établissement
            $footer = "\n\n" . $etablissement->getNom();
            $message .= $footer;
            $numbers = [];

            switch ($destinataire) {
                case 'ecole':
                    $eleves = $inscriptionRep->findBy([
                        'etablissement' => $etablissement,
                        'promo' => $session->get('promo')
                    ]);
                    $personnels = $personnelRep->listeDesEnseignantsActifParEtablissementParPromo(
                        $etablissement,
                        $session->get('promo')
                    );

                    $numbers = array_merge(
                        array_map(fn($e) => $e->getEleve()->getTelephone(), $eleves),
                        array_map(fn($p) => $p->getPersonnel()->getTelephone(), $personnels)
                    );
                    break;

                case 'eleves':
                    $eleves = $inscriptionRep->findBy([
                        'etablissement' => $etablissement,
                        'promo' => $session->get('promo')
                    ]);
                    $numbers = array_map(fn($e) => $e->getEleve()->getTelephone(), $eleves);
                    break;

                case 'enseignants':
                    $enseignants = $personnelRep->listeDesPersonnelsActifParTypeParEtablissementParPromo(
                        'enseignant',
                        'enseignant',
                        $etablissement,
                        $session->get('promo')
                    );
                    $numbers = array_map(fn($e) => $e->getPersonnel()->getTelephone(), $enseignants);
                    break;

                case 'personnels':
                    $personnels = $personnelRep->listeDesPersonnelsActifParTypeParEtablissementParPromo(
                        'personnel',
                        'personnel-enseignant',
                        $etablissement,
                        $session->get('promo')
                    );
                    $numbers = array_map(fn($e) => $e->getPersonnel()->getTelephone(), $personnels);
                    break;

                case 'pers_ens':
                    $personnels = $personnelRep->listeDesEnseignantsActifParEtablissementParPromo(
                        $etablissement,
                        $session->get('promo')
                    );
                    $numbers = array_map(fn($p) => $p->getPersonnel()->getTelephone(), $personnels);
                    break;

                default:
                    if (str_starts_with($destinataire, 'cursus_')) {
                        $id = (int) str_replace('cursus_', '', $destinataire);
                        $eleves = $inscriptionRep->listeDesElevesInscritsParCursus($id, $session->get('promo'));
                        $numbers = array_map(fn($e) => $e->getEleve()->getTelephone(), $eleves);

                    } elseif (str_starts_with($destinataire, 'form_')) {
                        $id = (int) str_replace('form_', '', $destinataire);
                        $eleves = $inscriptionRep->listeDesElevesInscritsParFormation($id, $session->get('promo'), $etablissement);
                        $numbers = array_map(fn($e) => $e->getEleve()->getTelephone(), $eleves);

                    } elseif (str_starts_with($destinataire, 'classe_')) {
                        $id = (int) str_replace('classe_', '', $destinataire);
                        $eleves = $inscriptionRep->listeDesElevesInscritsParClasse($id);
                        $numbers = array_map(fn($e) => $e->getEleve()->getTelephone(), $eleves);
                    }
                    break;
            }

            // Nettoyage
            $numbers = array_unique(array_filter($numbers));

            if (count($numbers) > 0) {
                $nbSent = $smsService->sendBulk(
                    $numbers,
                    $message,
                    $etablissement->getEntreprise()->getNom(), // expéditeur
                    'messagerie' // type de message
                );

                $this->addFlash("success", "Message envoyé à {$nbSent} destinataires ✅");
            } else {
                $this->addFlash("warning", "Aucun numéro trouvé pour ce destinataire.");
            }

            return $this->redirectToRoute(
                'app_gandaal_administration_secretariat_admin_messagerie_new',
                ['etablissement' => $etablissement->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('gandaal/administration/secretariat/admin/messagerie/new.html.twig', [
            'etablissement' => $etablissement,
            'cursuses' => $cursus,
            'formations' => $formations,
            'classes' => $classes,
        ]);
    }


    #[Route('/email/{etablissement}', name: 'app_gandaal_administration_secretariat_admin_messagerie_email')]
    public function email(
        Request $request,
        Etablissement $etablissement,
        CursusRepository $cursusRep,
        FormationRepository $formationRep,
        ClasseRepartitionRepository $classeRep,
        SessionInterface $session,
        EntityManagerInterface $em,
        InscriptionRepository $inscriptionRep,
        PersonnelActifRepository $personnelRep,
        EmailService $emailService,
        MailerInterface $mailer, LoggerInterface $logger,
    ): Response
    {
         $cursus = $cursusRep->findAll();
        $formations = $formationRep->findAll();
        $classes = $classeRep->findBy(['promo' => $session->get('promo')]);

        if ($request->isMethod('POST') && $request->get('emailDestinataire') && $request->get('emailMessage')) {
            $destinataire = $request->get('emailDestinataire');
            $message = $request->get('emailMessage');
            $sujet = $request->get('emailSubject');
            // $attachment = $request->get('emailAttachment');
            $attachment = $request->files->get('emailAttachment');
            // On ajoute un footer avec le nom de l’établissement
            $footer = "\n\n" . $etablissement->getNom();
            $message .= $footer;
            $emails = [];

            switch ($destinataire) {
                case 'ecole':
                    $eleves = $inscriptionRep->findBy([
                        'etablissement' => $etablissement,
                        'promo' => $session->get('promo')
                    ]);
                    $personnels = $personnelRep->listeDesEnseignantsActifParEtablissementParPromo(
                        $etablissement,
                        $session->get('promo')
                    );

                    $emails = array_merge(
                        array_map(fn($e) => $e->getEleve()->getEmail(), $eleves),
                        array_map(fn($p) => $p->getPersonnel()->getEmail(), $personnels)
                    );
                    break;

                case 'eleves':
                    $eleves = $inscriptionRep->findBy([
                        'etablissement' => $etablissement,
                        'promo' => $session->get('promo')
                    ]);
                    $emails = array_map(fn($e) => $e->getEleve()->getEmail(), $eleves);
                    break;

                case 'enseignants':
                    $enseignants = $personnelRep->listeDesPersonnelsActifParTypeParEtablissementParPromo(
                        'enseignant',
                        'enseignant',
                        $etablissement,
                        $session->get('promo')
                    );
                    $emails = array_map(fn($e) => $e->getPersonnel()->getEmail(), $enseignants);
                    break;

                case 'personnels':
                    $personnels = $personnelRep->listeDesPersonnelsActifParTypeParEtablissementParPromo(
                        'personnel',
                        'personnel-enseignant',
                        $etablissement,
                        $session->get('promo')
                    );
                    $emails = array_map(fn($e) => $e->getPersonnel()->getEmail(), $personnels);
                    break;

                case 'pers_ens':
                    $personnels = $personnelRep->listeDesEnseignantsActifParEtablissementParPromo(
                        $etablissement,
                        $session->get('promo')
                    );
                    $emails = array_map(fn($p) => $p->getPersonnel()->getEmail(), $personnels);
                    break;

                default:
                    if (str_starts_with($destinataire, 'cursus_')) {
                        $id = (int) str_replace('cursus_', '', $destinataire);
                        $eleves = $inscriptionRep->listeDesElevesInscritsParCursus($id, $session->get('promo'));
                        $emails = array_map(fn($e) => $e->getEleve()->getEmail(), $eleves);

                    } elseif (str_starts_with($destinataire, 'form_')) {
                        $id = (int) str_replace('form_', '', $destinataire);
                        $eleves = $inscriptionRep->listeDesElevesInscritsParFormation($id, $session->get('promo'), $etablissement);
                        $emails = array_map(fn($e) => $e->getEleve()->getEmail(), $eleves);

                    } elseif (str_starts_with($destinataire, 'classe_')) {
                        $id = (int) str_replace('classe_', '', $destinataire);
                        $eleves = $inscriptionRep->listeDesElevesInscritsParClasse($id);
                        $emails = array_map(fn($e) => $e->getEleve()->getEmail(), $eleves);
                    }
                    break;
            }

            // Nettoyage
            $emails = array_unique(array_filter($emails));

            if (count($emails) > 0) {

                $nbSent = $emailService->sendBulk(
                    $emails,
                    $sujet,
                    $message,
                    NULL,
                    $attachment
                );

                // dd($attachment);


                $this->addFlash("success", "Message envoyé à {$nbSent} destinataires ✅");
            } else {
                $this->addFlash("warning", "Aucun numéro trouvé pour ce destinataire.");
            }

            return $this->redirectToRoute(
                'app_gandaal_administration_secretariat_admin_messagerie_new',
                ['etablissement' => $etablissement->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('gandaal/administration/secretariat/admin/messagerie/new.html.twig', [
            'etablissement' => $etablissement,
            'cursuses' => $cursus,
            'formations' => $formations,
            'classes' => $classes,
        ]);
    }



    

    
}
