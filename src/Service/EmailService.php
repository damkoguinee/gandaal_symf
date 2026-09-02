<?php

namespace App\Service;

use App\Entity\EmailEnvoye;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use App\Service\LogicielService; // service avec estConnecteInternet()
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints\Email as EmailConstraint;

class EmailService
{
    private MailerInterface $mailer;
    private EntityManagerInterface $em;
    private LogicielService $outilService;
    private ValidatorInterface $validator;
    private string $defaultFrom;

    public function __construct(
        MailerInterface $mailer,
        EntityManagerInterface $em,
        LogicielService $outilService,
        ValidatorInterface $validator,
        string $mail_entreprise_noreply
    ) {
        $this->mailer = $mailer;
        $this->em = $em;
        $this->outilService = $outilService;
        $this->validator = $validator;
        $this->defaultFrom = $mail_entreprise_noreply;
    }

    /**
     * Vérifie si l’envoi d’email est autorisé (connexion internet)
     */
    private function canSend(): bool
    {
        return $this->outilService->estConnecteInternet();
    }

    /**
     * Vérifie si l'email est valide
     */
    private function isValidEmail(string $email): bool
    {
        $errors = $this->validator->validate($email, new EmailConstraint());
        return count($errors) === 0;
    }

    /**
     * Envoie un email unique avec pièce jointe optionnelle
     */
    public function sendOne(
        string $to,
        string $subject,
        string $message,
        ?string $from = null,
        ?UploadedFile $attachment = null
    ): bool {
        if (!$this->canSend()) {
            return false;
        }

        if (!$this->isValidEmail($to)) {
            return false;
        }

        $from = $from ?? $this->defaultFrom;

        try {
            $email = (new Email())
                ->from($from)
                ->to($to)
                ->subject($subject)
                ->text($message)
                ->html(nl2br($message));

            if ($attachment) {
                $email->attach(
                    file_get_contents($attachment->getPathname()),
                    $attachment->getClientOriginalName(),
                    $attachment->getMimeType()
                );
            }

            $this->mailer->send($email);

            // Optionnel : journalisation en base
            // $log = new EmailEnvoye();
            // $log->setDestinataire($to)
            //     ->setSujet($subject)
            //     ->setMessage($message)
            //     ->setDateEnvoie(new \DateTime());
            // $this->em->persist($log);
            // $this->em->flush();

            return true;

        } catch (\Exception $e) {
            // Tu peux logger $e->getMessage() ici
            return false;
        }
    }

    /**
     * Envoi en masse avec pièce jointe optionnelle
     * @param string[] $recipients
     */
    public function sendBulk(
        array $recipients,
        string $subject,
        string $message,
        ?string $from = null,
        ?UploadedFile $attachment = null,
        int $batchSize = 50
    ): int {
        if (!$this->canSend()) {
            return 0;
        }

        $sent = 0;
        $recipients = array_unique(array_filter($recipients));

        // Filtrer les emails invalides
        $recipients = array_filter($recipients, fn($email) => $this->isValidEmail($email));

        $chunks = array_chunk($recipients, $batchSize);
        $from = $from ?? $this->defaultFrom;

        foreach ($chunks as $chunk) {
            foreach ($chunk as $email) {
                if ($this->sendOne($email, $subject, $message, $from, $attachment)) {
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
