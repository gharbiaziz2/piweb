<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'reservation_voyage')]
class ReservationVoyage
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_reservation_voyage;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Reservation date is required.')]
    private \DateTimeInterface $date_reservation;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Reservation status is required.')]
    #[Assert\Choice(choices: ['EN_ATTENTE', 'CONFIRMEE', 'ANNULEE'], message: 'Invalid status selected.')]
    private string $statut = 'EN_ATTENTE';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Total amount is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Amount must be a valid number with up to 2 decimal places.')]
    #[Assert\GreaterThan(value: 0, message: 'Amount must be greater than 0.')]
    private string $montant_total;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reservationVoyages')]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false)]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Voyage::class, inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', nullable: false)]
    #[Assert\NotBlank(message: 'Voyage is required.')]
    private Voyage $voyage;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $numero_client = null;

    #[ORM\Column(type: 'decimal', precision: 8, scale: 2, nullable: true)]
    private ?string $bagage_weight = null;

    public function __construct()
    {
        $this->date_reservation = new \DateTime();
    }

    public function getIdReservationVoyage(): int
    {
        return $this->id_reservation_voyage;
    }

    public function getDateReservation(): \DateTimeInterface
    {
        return $this->date_reservation;
    }

    public function setDateReservation(\DateTimeInterface $date_reservation): self
    {
        $this->date_reservation = $date_reservation;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): self
    {
        $this->statut = $statut;
        return $this;
    }

    public function getMontantTotal(): string
    {
        return $this->montant_total;
    }

    public function setMontantTotal(string $montant_total): self
    {
        $this->montant_total = $montant_total;
        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getVoyage(): Voyage
    {
        return $this->voyage;
    }

    public function setVoyage(?Voyage $voyage): self
    {
        $this->voyage = $voyage;
        return $this;
    }

    // Backward compatibility methods
    public function getIdUser(): int
    {
        return $this->user->getId();
    }

    public function getIdVoyage(): int
    {
        return $this->voyage->getIdVoyage();
    }

    public function getNumeroClient(): ?string
    {
        return $this->numero_client;
    }

    public function setNumeroClient(?string $numero_client): self
    {
        $this->numero_client = $numero_client;
        return $this;
    }

    public function getBagageWeight(): ?string
    {
        return $this->bagage_weight;
    }

    public function setBagageWeight(?string $bagage_weight): self
    {
        $this->bagage_weight = $bagage_weight;
        return $this;
    }
}
