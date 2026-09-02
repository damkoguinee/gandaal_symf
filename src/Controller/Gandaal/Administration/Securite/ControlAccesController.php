<?php

namespace App\Controller\Gandaal\Administration\Securite;

use App\Service\SmsService;
use App\Entity\ControlAcces;
use App\Entity\ControlEleve;
use App\Entity\Etablissement;
use App\Service\EmailService;
use App\Entity\HeureTravaille;
use App\Form\ControlAccesType;
use App\Entity\ControlPersonnel;
use App\Repository\UserRepository;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\InscriptionRepository;
use App\Repository\ControlAccesRepository;
use App\Repository\ControlEleveRepository;
use App\Repository\PersonnelActifRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\FonctionnementScolaireRepository;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/gandaal/administration/securite/securite/control/acces')]
final class ControlAccesController extends AbstractController
{
    #[Route(name: 'app_gandaal_administration_securite_control_acces_index', methods: ['GET'])]
    public function index(ControlAccesRepository $controlAccesRepository): Response
    {
        return $this->render('gandaal/administration/securite/control_acces/index.html.twig', [
            'control_acces' => $controlAccesRepository->findAll(),
        ]);
    }

    #[Route('/new/{etablissement}', name: 'app_gandaal_administration_securite_control_acces_new', methods: ['GET', 'POST'])]
    public function new(Etablissement $etablissement, Request $request, UserRepository $userRep, SessionInterface $session, ControlAccesRepository $accesRep, EntityManagerInterface $entityManager): Response
    {
        if ($request->isXmlHttpRequest() && $request->get('identifiant')) {
            $identifiant = $request->get('identifiant');
            $user = $userRep->findOneBy(['matricule' => $identifiant]);

            if ($user) {
                $controlAcces = new ControlAcces();
                $dateAcces = new \DateTime(); 

                $heure = (int) $dateAcces->format('H');

                // Déterminer la période
                if ($heure >= 7 && $heure < 13) {
                    $periode = "matin";
                } else {
                    $periode = "soir";
                }
                $controlAcces->setUser($user)
                    ->setDateAcces($dateAcces)
                    ->setDateSaisie(new \DateTime())
                    ->setPromo($session->get('promo'))
                    ->setPeriode($periode)
                    ->setStatut('actif')
                    ->setTypeUser(($user->getTypeUser() == 'eleve') ? 'eleve' : 'personnel')
                    ->setSaisiePar($this->getUser());

                $entityManager->persist($controlAcces);
                $entityManager->flush();

                return $this->json([
                    'matricule' => $user->getMatricule(),
                    'prenom' => $user->getPrenom(),
                    'nom' => $user->getNom(),
                    'photo' => $user->getPhoto() // ou URL complète de la photo
                ]);
            }

            return new Response("error", 400);
        }



        if ($request->get('identifiant')) {
            $identifiant = $request->get('identifiant');
            $user = $userRep->findOneBy(['matricule' => $identifiant]);
            if ($user) {
                $controlAcces = new ControlAcces();
                $dateAcces = new \DateTime(); 

                $heure = (int) $dateAcces->format('H');

                // Déterminer la période
                if ($heure >= 7 && $heure < 13) {
                    $periode = "matin";
                } else {
                    $periode = "soir";
                }
                $controlAcces->setUser($user)
                        ->setDateAcces($dateAcces)
                        ->setDateSaisie(new \DateTime())
                        ->setPromo($session->get('promo'))
                        ->setPeriode($periode)
                        ->setStatut('actif')
                        ->setTypeUser(($user->getTypeUser() == 'eleve') ? 'eleve' : 'personnel')
                        ->setSaisiePar($this->getUser());
                
                $entityManager->persist($controlAcces);
                $entityManager->flush();


                $this->addFlash("success", "Accès autorisé avec succès");

                return $this->redirectToRoute('app_gandaal_administration_securite_control_acces_new', ['etablissement' => $etablissement->getId()], Response::HTTP_SEE_OTHER);
                    
            }

            $this->addFlash("warning", "Code inconnu :)");
            return $this->redirect($request->headers->get('referer'));
        }

        if ($request->get('dateAcces')) {
            $startDate = new \DateTime($request->get('dateAcces'));
        }else {
            $startDate = new \DateTime();
        }
        // ⚡ Commence à minuit
        $startDate->setTime(0, 0, 0);
        
        $page = $request->query->getInt('page', 1); // récupérer le numéro de page depuis l'URL
        $limit = 100;

        $acces = $accesRep->acces(
            promo: $session->get('promo'),
            startDate: $startDate,
            page: $page,
            limit: $limit
        );
        // Grouper par typeUser
        $accesesGrouped = [
            'personnel' => [],
            'enseignant' => [],
            'eleve' => [],
        ];

        foreach ($acces['data'] as $item) {
            $type = $item->getUser()->getTypeUser();
            if (isset($accesesGrouped[$type])) {
                $accesesGrouped[$type][] = $item;
            } else {
                // Au cas où un type non prévu apparaît
                $accesesGrouped[$type] = [$item];
            }
        }
        return $this->render('gandaal/administration/securite/control_acces/new.html.twig', [
            'etablissement' => $etablissement,
            'acceses' => $accesesGrouped,
            'page' => $acces['pageEncours'],  
            'limit' => $acces['limit'],        
            'nbrePages' => $acces['nbrePages'],
            'startDate' => $startDate,
        ]);
    }

    #[Route('/validation/absence/eleve/{etablissement}', name: 'app_gandaal_administration_securite_control_acces_validation_absence_eleve', methods: ['GET', 'POST'])]
    public function validationAbsenceEleve(Etablissement $etablissement, Request $request, UserRepository $userRep, SessionInterface $session, FonctionnementScolaireRepository $fonctionnementRep, InscriptionRepository $inscriptionRep,PersonnelActifRepository $personnelActifRep, EventRepository $eventRep, ControlAccesRepository $accesRep, SmsService $smsService, EmailService $emailService, ControlEleveRepository $absencesRep, EntityManagerInterface $em): Response
    {
        if ($request->get('dateAcces')) {
            $startDate = new \DateTime($request->get('dateAcces'));
        }else {
            $startDate = new \DateTime();
        }
        // ⚡ Commence à minuit
        $startDate->setTime(0, 0, 0);
        
        
        $page = $request->query->getInt('page', 1); // récupérer le numéro de page depuis l'URL
        $limit = 3000;
        $periode = $request->get('periode');
        $acces = $accesRep->acces(
            promo: $session->get('promo'),
            startDate: $startDate,
            statut: ['actif'],
            typeUser: ['eleve'],
            periode: [$periode],
            page: $page,
            limit: $limit
        );

        $presences = $acces['data'] ?? [];

        if (empty($presences)) {
            $this->addFlash('warning', 'Aucune présence enregistrée pour cette période. Validation annulée.');
            return $this->redirect($request->headers->get('referer'));
        }
      
        $inscriptions = $inscriptionRep->findBy([
            'promo' => $session->get('promo'),
            'etablissement' => $etablissement
        ]);


        // ✅ Récupérer les IDs des élèves présents
        $presentIds = array_map(fn($p) => $p->getUser()->getId(), $presences);

        // ✅ Identifier les absents
        $absences = array_filter($inscriptions, function ($inscription) use ($presentIds) {
            return !in_array($inscription->getEleve()->getId(), $presentIds);
        });

        // dd($presences, $presentIds, $absences);
        // ✅ Récupération du trimestre courant
        $trimestreObj = $fonctionnementRep->recuperationTrimestre(
            new \DateTime("now"),
            $etablissement,
            $session->get('promo')
        );
        $trimestre = $trimestreObj ? substr($trimestreObj[0]->getNom(), 0, 1) : 1;

        // ✅ Date du jour (soit donnée, soit today)
        $startDate = $request->get('dateAcces')
            ? new \DateTime($request->get('dateAcces'))
            : new \DateTime();

        $startDate->setTime(0, 0, 0);
        $dateJour = $startDate->format('Y-m-d');

        $allMessages = []; // suivi des SMS envoyés
        // ✅ Enregistrement des absences
        foreach ($absences as $inscription) {
            $classe = $inscription->getClasse();
            // Récupération des éventuels événements de la journée
            $events = $eventRep->listeEvenementParClasseParTypeParPromoParEtablissementCompriseEntre(
                $classe,
                $periode,
                $dateJour,
                $dateJour,
                $session->get('promo'),
                $etablissement
            );

            if ($events) {
                foreach ($events as $event) {
                    $controlEleve = (new ControlEleve())
                        ->setEvent($event)
                        ->setEtablissement($etablissement)
                        ->setPromo($session->get('promo'))
                        ->setSaisiePar($this->getUser())
                        ->setDateSaisie(new \DateTime("now"))
                        ->setDateControl($event->getStart())
                        ->setType("absence global")
                        ->setInscription($inscription)
                        ->setCommentaire($periode)
                        ->setDuree($event->getDuree())
                        ->setTrimestre($trimestre);

                    $em->persist($controlEleve);
                }
            } else {
                $controlEleve = (new ControlEleve())
                    ->setEtablissement($etablissement)
                    ->setPromo($session->get('promo'))
                    ->setSaisiePar($this->getUser())
                    ->setDateSaisie(new \DateTime("now"))
                    ->setDateControl(new \DateTime("now"))
                    ->setType("absence global")
                    ->setInscription($inscription)
                    ->setCommentaire($periode)
                    ->setDuree(1)
                    ->setTrimestre($trimestre);

                $em->persist($controlEleve);
            }
             // envoi de message d'alerte aux parents pour les absents
            $eleve = $inscription->getEleve();
            $filiations = $eleve->getFiliations();

            // ✅ Message personnalisé
            $message = sprintf(
                "Bonjour, votre enfant %s %s %s de la classe %s est absent(e) ce %s.",
                $eleve->getPrenom(),
                $eleve->getNom(),
                'matricule '.$eleve->getMatricule(),
                $inscription->getClasse()->getNom(),
                (new \DateTime())->format('d/m/Y')
            );

            // ✅ Récupération des numéros uniques par élève
            $numbers = [];
            foreach ($filiations as $filiation) {
                if (!empty($filiation->getTelephone())) {
                    $numbers[] = $filiation->getTelephone();
                }
            }
            $numbers = array_unique($numbers);
            if (count($numbers) > 0) {
                // ✅ Envoi du SMS à chaque numéro unique
                foreach ($numbers as $number) {
                    $smsService->sendOne(
                        $number,
                        $message,
                        $etablissement->getEntreprise()->getNom(), // expéditeur
                        'messagerie'
                    );

                    $allMessages[] = [
                        "to" => $number,
                        "message" => $message
                    ];
                }
            }

            // ✅ Récupération des emails uniques par élève
            $emails = [];
            foreach ($filiations as $filiation) {
                if (!empty($filiation->getEmail())) {
                    $emails[] = $filiation->getEmail();
                }
            }
            $emails = array_unique($emails);

            if (count($emails) > 0) {
                // ✅ Envoi de l'email à chaque email unique
                foreach ($emails as $email) {
                    $nbSent = $emailService->sendOne(
                        $email,
                        'alerte absence',
                        $message
                    );
                }
            }
        }

        // ✅ Changement de statut des présences
        foreach ($presences as $presence) {
            if ($presence instanceof \App\Entity\ControlAcces) {
                $presence->setStatut('traite'); 
                $em->persist($presence);
            }
        }

        $em->flush();

        $this->addFlash("success", "Les absences sont validées avec succès :)");
        return $this->redirect($request->headers->get('referer'));


    }

    #[Route('/validation/absence/personnel/{etablissement}', name: 'app_gandaal_administration_securite_control_acces_validation_absence_personnel', methods: ['GET', 'POST'])]
    public function validationAbsencePersonnel(Etablissement $etablissement, Request $request, UserRepository $userRep, SessionInterface $session, FonctionnementScolaireRepository $fonctionnementRep, PersonnelActifRepository $personnelActifRep, EventRepository $eventRep, ControlAccesRepository $accesRep, SmsService $smsService, EmailService $emailService, ControlEleveRepository $absencesRep, EntityManagerInterface $em): Response
    {
        if ($request->get('dateAcces')) {
            $startDate = new \DateTime($request->get('dateAcces'));
        }else {
            $startDate = new \DateTime();
        }
        // ⚡ Commence à minuit
        $startDate->setTime(0, 0, 0);
        
        
        $page = $request->query->getInt('page', 1); // récupérer le numéro de page depuis l'URL
        $limit = 3000;
        $periode = $request->get('periode');
        $acces = $accesRep->acces(
            promo: $session->get('promo'),
            startDate: $startDate,
            statut: ['actif'],
            typeUser: ['personnel'],
            periode: [$periode],
            page: $page,
            limit: $limit
        );

        $presences = $acces['data'] ?? [];

        if (empty($presences)) {
            $this->addFlash('warning', 'Aucune présence enregistrée pour cette période. Validation annulée.');
            return $this->redirect($request->headers->get('referer'));
        }

        $personnels = $personnelActifRep->personnelActifParEtablissementParPromo(etablissement: $etablissement, promo: $session->get('promo') );


        // ✅ Récupérer les IDs des élèves présents
        $presentIds = array_map(fn($p) => $p->getUser()->getId(), $presences);

        // ✅ Identifier les absents
        $absences = array_filter($personnels, function ($personnel) use ($presentIds) {
            return !in_array($personnel->getPersonnel()->getId(), $presentIds);
        });

        // dd($presences, $presentIds, $absences);
        // ✅ Récupération du trimestre courant
        $trimestreObj = $fonctionnementRep->recuperationTrimestre(
            new \DateTime("now"),
            $etablissement,
            $session->get('promo')
        );
        $trimestre = $trimestreObj ? substr($trimestreObj[0]->getNom(), 0, 1) : 1;

        // ✅ Date du jour (soit donnée, soit today)
        $startDate = $request->get('dateAcces')
            ? new \DateTime($request->get('dateAcces'))
            : new \DateTime();

        $startDate->setTime(0, 0, 0);
        $dateJour = $startDate->format('Y-m-d');

        $allMessages = []; // suivi des SMS envoyés
        // ✅ Enregistrement des absences
        foreach ($absences as $personnelActif) {
            // Récupération des éventuels événements de la journée
            $events = $eventRep->eventPersonnelUnique(
                personnel: $personnelActif,
                periode: $periode,
                startDate: $dateJour,
                endDate: $dateJour,
                promo: $session->get('promo'),
                etablissement: $etablissement
            );

            if ($events) {
                foreach ($events as $event) {
                    // enregistrement des heures de travail pour la comptabilité

                    $heureTravaille = new HeureTravaille();
                    $heureTravaille->setEvent($event)
                            ->setHeurePrev($event->getDuree())
                            ->setHeureReel($event->getDuree())
                            ->setPromo($session->get('promo'))
                            ->setEtablissement($etablissement)
                            ->setSaisiePar($this->getUser())
                            ->setDateSaisie(new \DateTime())
                            ->setPeriode(new \DateTime($dateJour));

                    $em->persist($heureTravaille);
                    // on enregistre l'absence avec l'evenement
                    $controlPersonnel = (new ControlPersonnel())
                        ->setEtablissement($etablissement)
                        ->setPromo($session->get('promo'))
                        ->setSaisiePar($this->getUser())
                        ->setDateSaisie(new \DateTime("now"))
                        ->setDateControl(new \DateTime($dateJour))
                        ->setPersonnel($personnelActif)
                        ->setEvent($event)
                        ->setPeriode($periode);

                    $em->persist($controlPersonnel);
                }
            } else {
                // on enregistre l'absence uniquement
                $controlPersonnel = (new ControlPersonnel())
                    ->setEtablissement($etablissement)
                    ->setPromo($session->get('promo'))
                    ->setSaisiePar($this->getUser())
                    ->setDateSaisie(new \DateTime("now"))
                    ->setDateControl(new \DateTime($dateJour))
                    ->setPersonnel($personnelActif)
                    ->setPeriode($periode);

                $em->persist($controlPersonnel);
            }
             // envoi de message d'alerte aux parents pour les absents
            $personnel = $personnelActif->getPersonnel();

            // Récupérer la date actuelle
            $date = (new \DateTime($dateJour))->format('d/m/Y');

            // Message personnalisé avec la période
            $message = sprintf(
                "Bonjour %s %s (matricule %s),\n\nVous avez été enregistré(e) comme ABSENT(E) pour la période du %s le %s.\n\nMerci de prendre note.\n\nCordialement,",
                $personnel->getPrenom(),
                $personnel->getNom(),
                $personnel->getMatricule(),
                $date,
                $periode // "Matin", "Soir" ou "Jour"
            );


            // ✅ Récupération des numéros uniques par élève
            $number = $personnel->getTelephone();
            if ($number) {
                $smsService->sendOne(
                    $number,
                    $message,
                    $etablissement->getEntreprise()->getNom(), // expéditeur
                    'messagerie'
                );

                $allMessages[] = [
                    "to" => $number,
                    "message" => $message
                ];
                
            }

            // ✅ Récupération des emails uniques par élève
            $email = $personnel->getEmail();

            if ($email) {
                // ✅ Envoi de l'email à chaque email unique
                $nbSent = $emailService->sendOne(
                    $email,
                    'alerte absence',
                    $message
                );
                
            }
        }

        // ✅ Changement de statut des présences
        foreach ($presences as $presence) {
            if ($presence instanceof \App\Entity\ControlAcces) {
                $presence->setStatut('traite'); 
                $em->persist($presence);
            }
        }

        $em->flush();

        $this->addFlash("success", "Les absences sont validées avec succès :)");
        return $this->redirect($request->headers->get('referer'));


    }

    #[Route('/show/{id}/{etablissement}', name: 'app_gandaal_administration_securite_control_acces_show', methods: ['GET'])]
    public function show(ControlAcces $controlAcce, Etablissement $etablissement): Response
    {
        return $this->render('gandaal/administration/securite/control_acces/show.html.twig', [
            'control_acce' => $controlAcce,
            'etablissement' => $etablissement,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_gandaal_administration_securite_control_acces_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ControlAcces $controlAcce, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ControlAccesType::class, $controlAcce);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_gandaal_administration_securite_control_acces_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('gandaal/administration/securite/control_acces/edit.html.twig', [
            'control_acce' => $controlAcce,
            'form' => $form,
        ]);
    }

    #[Route('/delete/{id}/{etablissement}', name: 'app_gandaal_administration_securite_control_acces_delete', methods: ['POST'])]
    public function delete(Request $request, ControlAcces $controlAcce, Etablissement $etablissement, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$controlAcce->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($controlAcce);
            $entityManager->flush();
        }
        $this->addFlash("success", "Accès annulé avec succès");
        return $this->redirectToRoute('app_gandaal_administration_securite_control_acces_new', ['etablissement' => $etablissement->getId()], Response::HTTP_SEE_OTHER);
    }



    
}
