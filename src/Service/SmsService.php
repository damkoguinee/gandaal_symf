<?php

namespace App\Service;

use App\Entity\SmsEnvoyes;
use App\Repository\ConfigSmsRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ConfigurationSmsRepository;

class SmsService
{
    private $orangeService;
    private $em;
    private $configSmsRep;
    private $outilService; // ton service avec estConnecteInternet(), normaliserTelephone(), verifierForfaitDisponible()

    public function __construct(
        OrangeSmsService $orangeService,
        EntityManagerInterface $em,
        ConfigurationSmsRepository $configSmsRep,
        LogicielService $outilService
    ) {
        $this->orangeService = $orangeService;
        $this->em = $em;
        $this->configSmsRep = $configSmsRep;
        $this->outilService = $outilService;
    }

    /**
     * Vérifie si l’envoi de SMS est autorisé (internet + config + forfait)
     */
    private function canSend(string $type = 'general'): bool
    {
        if (!$this->outilService->estConnecteInternet()) {
            return false;
        }

        $etatNotification = $this->configSmsRep->findOneBy(['nom' => $type, 'etat' => 'actif']);
        if (!$etatNotification) {
            return false;
        }


        return $this->outilService->verifierForfaitDisponible() !== null;
    }

    /**
     * Envoi d’un SMS unique
     */
    public function sendOne(string $phone, string $message, string $senderName = 'Ecole', string $type = 'general'): bool
    {
        if (!$this->canSend($type)) {
            return false;
        }

        $telephone = $this->outilService->normaliserTelephone($phone);
        if (!$telephone || strlen($telephone) < 9) {
            return false;
        }

        $senderNumber = 'tel:+2240000'; // numéro expéditeur

        $response = $this->orangeService->sendSms(
            $telephone,
            $senderNumber,
            $message,
            $senderName
        );

        if (isset($response['outboundSMSMessageRequest']['resourceURL'])) {
            $sms = new SmsEnvoyes();
            $sms->setDestinataire($telephone)
                ->setMessage($message)
                ->setCommentaire("Envoi via service SMS")
                ->setDateEnvoie(new \DateTime())
                ->setForfait($this->outilService->verifierForfaitDisponible());

            $this->em->persist($sms);
            $this->em->flush();

            return true;
        }

        return false;
    }

    /**
     * Envoi en masse (batch par 100 ou 200 pour éviter limites API)
     */
    public function sendBulk(array $phones, string $message, string $senderName = 'Ecole', string $type = 'general', int $batchSize = 100): int
    {
        $sent = 0;
        if (!$this->canSend($type)) {
            return 0;
        }

        // Nettoyage numéros
        $phones = array_unique(array_filter($phones));

        // Découper en lots
        $chunks = array_chunk($phones, $batchSize);
        foreach ($chunks as $chunk) {
            foreach ($chunk as $phone) {
                if ($this->sendOne($phone, $message, $senderName, $type)) {
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
