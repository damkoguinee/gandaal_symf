<?php

namespace App\Controller\Gandaal\AdminSite;

use App\Entity\Signataire;
use App\Form\SignataireType;
use App\Entity\Etablissement;
use App\Repository\SignataireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/gandaal/admin/site/signataire')]
final class SignataireController extends AbstractController
{
    #[Route('/index/{etablissement}', name: 'app_gandaal_admin_site_signataire_index', methods: ['GET'])]
    public function index(SignataireRepository $signataireRepository, SessionInterface $session, Etablissement $etablissement): Response
    {
        $signataires = $signataireRepository->findBy(['etablissement' => $etablissement, 'promo' => $session->get('promo')]);
        $groupes = [];

            foreach ($signataires as $s) {
                $type = $s->getTypeDocument();

                if (!isset($groupes[$type])) {
                    $groupes[$type] = [];
                }

                $groupes[$type][] = $s;
            }
        return $this->render('gandaal/admin_site/signataire/index.html.twig', [
            'groupes' => $groupes,
            'etablissement' => $etablissement
        ]);
    }

    #[Route('/new/{etablissement}', name: 'app_gandaal_admin_site_signataire_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SessionInterface $session, Etablissement $etablissement): Response
    {
        $signataire = new Signataire();
        $form = $this->createForm(SignataireType::class, $signataire, ['promo' => $session->get('promo')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $signataire->setEtablissement($etablissement)
            ->setPromo($session->get('promo'));
            $entityManager->persist($signataire);
            $entityManager->flush();

            return $this->redirectToRoute('app_gandaal_admin_site_signataire_index', ['etablissement'=> $etablissement->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('gandaal/admin_site/signataire/new.html.twig', [
            'signataire' => $signataire,
            'form' => $form,
            'etablissement' => $etablissement
        ]);
    }

    #[Route('/{id}/{etablissement}', name: 'app_gandaal_admin_site_signataire_show', methods: ['GET'])]
    public function show(Signataire $signataire, Etablissement $etablissement): Response
    {
        return $this->render('gandaal/admin_site/signataire/show.html.twig', [
            'signataire' => $signataire,
            'etablissement' => $etablissement
        ]);
    }

    #[Route('/{id}/edit/{etablissement}', name: 'app_gandaal_admin_site_signataire_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Signataire $signataire, SessionInterface $session, EntityManagerInterface $entityManager, Etablissement $etablissement): Response
    {
        $form = $this->createForm(SignataireType::class, $signataire, ['promo' => $session->get('promo')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_gandaal_admin_site_signataire_index', ['etablissement'=> $etablissement->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('gandaal/admin_site/signataire/edit.html.twig', [
            'signataire' => $signataire,
            'form' => $form,
            'etablissement' => $etablissement
        ]);
    }

    #[Route('/{id}/{etablissement}', name: 'app_gandaal_admin_site_signataire_delete', methods: ['POST'])]
    public function delete(Request $request, Signataire $signataire, EntityManagerInterface $entityManager, Etablissement $etablissement): Response
    {
        if ($this->isCsrfTokenValid('delete'.$signataire->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($signataire);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_gandaal_admin_site_signataire_index', ['etablissement'=> $etablissement->getId()], Response::HTTP_SEE_OTHER);
    }
}
