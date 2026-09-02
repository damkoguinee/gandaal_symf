<?php

namespace App\Entity;

use App\Repository\ControlPersonnelRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ControlPersonnelRepository::class)]
class ControlPersonnel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'controlPersonnels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?PersonnelActif $personnel = null;

    #[ORM\Column(length: 6)]
    private ?string $promo = null;

    #[ORM\ManyToOne(inversedBy: 'controlPersonnels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Etablissement $etablissement = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateControl = null;

    #[ORM\Column(length: 20)]
    private ?string $periode = null;

    #[ORM\Column]
    private ?\DateTime $dateSaisie = null;

    #[ORM\ManyToOne(inversedBy: 'controlPersonnels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $saisiePar = null;

    #[ORM\ManyToOne(inversedBy: 'controlPersonnels')]
    private ?Event $event = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPersonnel(): ?PersonnelActif
    {
        return $this->personnel;
    }

    public function setPersonnel(?PersonnelActif $personnel): static
    {
        $this->personnel = $personnel;

        return $this;
    }

    public function getPromo(): ?string
    {
        return $this->promo;
    }

    public function setPromo(string $promo): static
    {
        $this->promo = $promo;

        return $this;
    }

    public function getEtablissement(): ?Etablissement
    {
        return $this->etablissement;
    }

    public function setEtablissement(?Etablissement $etablissement): static
    {
        $this->etablissement = $etablissement;

        return $this;
    }

    public function getDateControl(): ?\DateTime
    {
        return $this->dateControl;
    }

    public function setDateControl(\DateTime $dateControl): static
    {
        $this->dateControl = $dateControl;

        return $this;
    }

    public function getPeriode(): ?string
    {
        return $this->periode;
    }

    public function setPeriode(string $periode): static
    {
        $this->periode = $periode;

        return $this;
    }

    public function getDateSaisie(): ?\DateTime
    {
        return $this->dateSaisie;
    }

    public function setDateSaisie(\DateTime $dateSaisie): static
    {
        $this->dateSaisie = $dateSaisie;

        return $this;
    }

    public function getSaisiePar(): ?User
    {
        return $this->saisiePar;
    }

    public function setSaisiePar(?User $saisiePar): static
    {
        $this->saisiePar = $saisiePar;

        return $this;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }
}
