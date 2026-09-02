<?php

namespace App\Controller\Gandaal\Admin;

use App\Entity\CategorieMatiere;
use App\Form\CategorieMatiereType;
use App\Repository\CategorieMatiereRepository;
use App\Repository\DevoirEleveRepository;
use App\Repository\EleveRepository;
use App\Repository\FraisScolariteRepository;
use App\Repository\InscriptionRepository;
use App\Repository\PaiementEleveRepository;
use App\Repository\TranchePaiementRepository;
use App\Repository\UserMajRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gandaal/admin/reajustement')]
class ReajustementController extends AbstractController
{
    #[Route('/photo', name: 'app_gandaal_admin_reajustement_photo', methods: ['GET'])]
    public function index(EleveRepository $eleveRep, Request $request, EntityManagerInterface $em, InscriptionRepository $inscriptionRep): Response
    {
        $eleves = $eleveRep->findAll();

        foreach ($eleves as $key => $eleve) {
            // Récupère la photo actuelle
            $photo = $eleve->getPhoto();
            if ($photo) {
                # code...
                // Utilise une expression régulière pour vérifier si la photo a déjà une extension
                if (!preg_match('/\.(jpg|jpeg|png|gif|bmp|tiff|webp)$/i', $photo)) {
                    // Si aucune extension d'image n'est trouvée, ajoute '.jpg' par défaut
                    $eleve->setPhoto($photo . '.jpg');
                    
                    // Persist la modification
                    $em->persist($eleve);
                }
            }else{
                $eleve->setPhoto("default.jpg");
                $em->persist($eleve);
            }
            
        }
        $em->flush();
        $referer = $request->headers->get('referer');
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
   
    }

    #[Route('/photo/dossier', name: 'app_gandaal_admin_reajustement_photo_dossier', methods: ['GET'])]
    public function photoDossier(EleveRepository $eleveRep, Request $request, EntityManagerInterface $em): Response
    {
        $eleves = $eleveRep->findAll();
        $dossierPath = $this->getParameter('kernel.project_dir') . '/public/dossier/eleves/';

        foreach ($eleves as $eleve) {
            $matricule = $eleve->getMatricule();

            // Cherche le fichier correspondant, quelle que soit l’extension ou la casse
            $pattern = $dossierPath . $matricule . '.*';
            $fichiers = glob($pattern); // ex: ['1234.JPG', '1234.png']

            if (!empty($fichiers)) {
                // Prend le premier fichier trouvé
                $fichierOriginal = $fichiers[0];
                $extension = pathinfo($fichierOriginal, PATHINFO_EXTENSION);

                // Si l’extension n’est pas déjà jpg, on la renomme
                if (strtolower($extension) !== 'jpg') {
                    $nouveauFichier = $dossierPath . $matricule . '.jpg';
                    rename($fichierOriginal, $nouveauFichier);
                } else {
                    $nouveauFichier = $fichierOriginal;
                }

                // Met à jour la photo de l’élève
                $eleve->setPhoto($matricule . '.jpg');
                $em->persist($eleve);
            }
        }

        $em->flush();

        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
    }


    #[Route('/naissance', name: 'app_gandaal_admin_reajustement_naissance', methods: ['GET'])]
    public function naissance(EleveRepository $eleveRep, UserMajRepository $userMajRep, UserRepository $userRep, Request $request, EntityManagerInterface $em, InscriptionRepository $inscriptionRep): Response
    {
        $eleves = $userMajRep->findBy(['typeUser' => 'eleve']);

        foreach ($eleves as $key => $eleve) {
            $user = $userRep->find($eleve);
            
            if ($eleve->getDateNaissance()) {
                if (!$user->getDateNaissance()) {
                    $user->setDateNaissance($eleve->getDateNaissance());

                }
            }

            
        }
        $em->flush();
        $referer = $request->headers->get('referer');
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
   
    }

    #[Route('/tranche', name: 'app_gandaal_admin_reajustement_tranche', methods: ['GET'])]
    public function scolarite(FraisScolariteRepository $fraisScolariteRepository, TranchePaiementRepository $trancheRep, SessionInterface $session, Request $request, EntityManagerInterface $em): Response
    {
        $frais = $fraisScolariteRepository->findBy(['promo' => $session->get('promo')]);
        foreach ($frais as $key => $value) {
            $value->setTranche(($value->getTranche()->getId() == 1) ? $trancheRep->find(5) : $trancheRep->find(6));
            $em->persist($value);
            // dd($value);
        }
        $em->flush();
        $referer = $request->headers->get('referer');
        // return $this->redirect($referer);  
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);

    }

    #[Route('/tranche1', name: 'app_gandaal_admin_reajustement_tranche_minuscule_1', methods: ['GET'])]
    public function trancheMinuscule(PaiementEleveRepository $paiementRep, SessionInterface $session, Request $request, EntityManagerInterface $em): Response
    {
        $paiements = $paiementRep->findBy(['promo' => $session->get('promo'), 'typePaie' => '1ère Tranche']);
        
        foreach ($paiements as $key => $value) {
            $value->setTypePaie('1ère tranche');
            $em->persist($value);
            // dd($value);
        }
        $em->flush();

        $referer = $request->headers->get('referer');
        // return $this->redirect($referer);  
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);

    }

    #[Route('/tranche2', name: 'app_gandaal_admin_reajustement_tranche_minuscule_2', methods: ['GET'])]
    public function tranche2(PaiementEleveRepository $paiementRep, SessionInterface $session, Request $request, EntityManagerInterface $em): Response
    {
        $paiements = $paiementRep->findBy(['promo' => $session->get('promo'), 'typePaie' => '2ème Tranche']);
        
        foreach ($paiements as $key => $value) {
            $value->setTypePaie('2ème tranche');
            $em->persist($value);
            // dd($value);
        }
        $em->flush();

        $referer = $request->headers->get('referer');
        // return $this->redirect($referer);  
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);

    }

    #[Route('/tranche3', name: 'app_gandaal_admin_reajustement_tranche_minuscule_3', methods: ['GET'])]
    public function tranche3(PaiementEleveRepository $paiementRep, SessionInterface $session, Request $request, EntityManagerInterface $em): Response
    {
        $paiements = $paiementRep->findBy(['promo' => $session->get('promo'), 'typePaie' => '3ème Tranche']);
        
        foreach ($paiements as $key => $value) {
            $value->setTypePaie('3ème tranche');
            $em->persist($value);
            // dd($value);
        }
        $em->flush();

        $referer = $request->headers->get('referer');
        // return $this->redirect($referer);  
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);

    }

    #[Route('/non/paye', name: 'app_gandaal_admin_reajustement_non_paye', methods: ['GET'])]
    public function nonPayes(EleveRepository $eleveRep, UserMajRepository $userMajRep, UserRepository $userRep, Request $request, EntityManagerInterface $em, PaiementEleveRepository $paiementEleveRep, InscriptionRepository $inscriptionRep): Response
    {
        $elevesSansPaiement = [];

        $eleves = $inscriptionRep->findBy(['promo' => '2026']);

        foreach ($eleves as $eleve) {
            $paiements = $paiementEleveRep->findOneBy(['inscription' => $eleve->getId()]);
            
            if (!$paiements) {
                $elevesSansPaiement[] = $eleve;
            }
        }

        // Par exemple : debug des élèves qui n'ont rien payé
        // dd($elevesSansPaiement);
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
   
    }

     #[Route('/devoir', name: 'app_gandaal_admin_reajustement_devoir', methods: ['GET'])]
    public function Devoir(EleveRepository $eleveRep, SessionInterface $session, Request $request, EntityManagerInterface $em, DevoirEleveRepository $devoirRep, InscriptionRepository $inscriptionRep): Response
    {

        $devoirs = $devoirRep->listeDevoirsParAn(promo: $session->get('promo'));
        
        foreach ($devoirs as $devoir) {

            $date = $devoir->getDateDevoir(); // DateTime

            // créer une nouvelle date avec +1 an
            $nouvelleDate = (clone $date)->modify('+1 year');

            $devoir->setDateDevoir($nouvelleDate);

            $em->persist($devoir);
        }
        $em->flush();
        return $this->redirectToRoute('app_home', [], Response::HTTP_SEE_OTHER);
   
    }
}
