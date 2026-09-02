<?php

namespace App\Controller\Gandaal\Administration\Pedagogie\Admin;

use App\Entity\Etablissement;
use App\Entity\ConfigAppreciation;
use App\Form\ConfigAppreciationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\ConfigAppreciationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/gandaal/administration/pedagogie/admin/config/appreciation')]
final class ConfigAppreciationController extends AbstractController
{
    #[Route('/{etablissement}', name: 'app_gandaal_pedagogie_admin_config_appreciation_index', methods: ['GET'])]
    public function index(ConfigAppreciationRepository $configAppreciationRepository, Etablissement $etablissement): Response
    {
        $appreciations = $configAppreciationRepository->findAllOrderedByCursusAndMin();
        $grouped = [];

        foreach ($appreciations as $app) {
            $cursusNom = $app->getCursus()->getNom();

            if (!isset($grouped[$cursusNom])) {
                $grouped[$cursusNom] = [];
            }

            $grouped[$cursusNom][] = $app;
        }

        return $this->render('gandaal/administration/pedagogie/admin/config_appreciation/index.html.twig', [
            'grouped_appreciations' => $grouped,
            'etablissement' => $etablissement,
        ]);
    }

    #[Route('/new/{etablissement}', name: 'app_gandaal_pedagogie_admin_config_appreciation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, Etablissement $etablissement): Response
    {
        $configAppreciation = new ConfigAppreciation();
        $form = $this->createForm(ConfigAppreciationType::class, $configAppreciation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($configAppreciation);
            $entityManager->flush();

            return $this->redirectToRoute('app_gandaal_pedagogie_admin_config_appreciation_index', ['etablissement' => $etablissement->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('gandaal/administration/pedagogie/admin/config_appreciation/new.html.twig', [
            'config_appreciation' => $configAppreciation,
            'form' => $form,
            'etablissement' => $etablissement,
        ]);
    }

    #[Route('/{id}/{etablissement}', name: 'app_gandaal_pedagogie_admin_config_appreciation_show', methods: ['GET'])]
    public function show(ConfigAppreciation $configAppreciation, Etablissement $etablissement): Response
    {
        return $this->render('gandaal/administration/pedagogie/admin/config_appreciation/show.html.twig', [
            'config_appreciation' => $configAppreciation,
            'etablissement' => $etablissement,
        ]);
    }

    #[Route('/{id}/edit/{etablissement}', name: 'app_gandaal_pedagogie_admin_config_appreciation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ConfigAppreciation $configAppreciation, EntityManagerInterface $entityManager, Etablissement $etablissement): Response
    {
        $form = $this->createForm(ConfigAppreciationType::class, $configAppreciation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_gandaal_pedagogie_admin_config_appreciation_index', ['etablissement' => $etablissement->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('gandaal/administration/pedagogie/admin/config_appreciation/edit.html.twig', [
            'config_appreciation' => $configAppreciation,
            'form' => $form,
            'etablissement' => $etablissement,
        ]);
    }

    #[Route('/{id}/{etablissement}', name: 'app_gandaal_pedagogie_admin_config_appreciation_delete', methods: ['POST'])]
    public function delete(Request $request, ConfigAppreciation $configAppreciation, EntityManagerInterface $entityManager, Etablissement $etablissement): Response
    {
        if ($this->isCsrfTokenValid('delete'.$configAppreciation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($configAppreciation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_gandaal_pedagogie_admin_config_appreciation_index', ['etablissement' => $etablissement->getId()], Response::HTTP_SEE_OTHER);
    }
}
