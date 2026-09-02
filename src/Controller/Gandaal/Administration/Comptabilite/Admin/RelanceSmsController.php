<?php

namespace App\Controller\Gandaal\Administration\Comptabilite\Admin;

use App\Service\LogicielService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/gandaal/administration/comptabilite/admin/relance/sms')]
class RelanceSmsController extends AbstractController
{
    #[Route('/', name: 'app_gandaal_administration_comptabilite_admin_send_sms_retards')]
    public function sendSms(Request $request, KernelInterface $kernel, SessionInterface $session, LogicielService $service): Response
    {
        if ($service->estConnecteInternet()) {
            $etablissementId = $request->query->get('etablissement'); 
            $classeId        = $request->query->get('classe');
            $trancheId       = $request->query->get('tranche');
            $promo           = $session->get('promo');
            $inscription     = $request->query->get('inscription');

            if (!$etablissementId || !$promo) {
                return new Response("<pre>Paramètres manquants : etablissement et promo requis.</pre>", 400);
            }
            // Charger l'application Console Symfony
            $application = new Application($kernel);
            $application->setAutoExit(false);

            // ✅ On passe les options avec "--" car ce ne sont pas des arguments
            $input = new ArrayInput([
                'command'         => 'app:send-retard-paiement-sms',
                '--etablissement' => $etablissementId,
                '--classe'        => $classeId,
                '--tranche'       => $trancheId,
                '--promo'         => $promo,
                '--inscription'         => $inscription,
            ]);

            $output = new BufferedOutput();
            $application->run($input, $output);

            $this->addFlash('success', 'Envoi des SMS terminé avec succès ✅');

            // Redirection vers la page précédente
            $referer = $request->headers->get('referer');
            return $this->redirect($referer ?? $this->generateUrl('app_dashboard'));
        }else {
            $this->addFlash('warning', 'Vous devez vous connecter à internet');
            $referer = $request->headers->get('referer');
            return $this->redirect($referer ?? $this->generateUrl('app_dashboard'));
        }
    }
}
