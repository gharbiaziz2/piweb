<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'reservation_activite')]
class ReservationActivite
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_reservation_activite;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Reservation date is required.')]
    private \DateTimeInterface $date_reservation;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Status is required.')]
    #[Assert\Choice(choices: ['EN_ATTENTE', 'CONFIRMEE', 'ANNULEE'], message: 'Invalid status selected.')]
    private string $statut = 'EN_ATTENTE';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Total amount is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Amount must be a valid number with up to 2 decimal places.')]
    #[Assert\GreaterThan(value: 0, message: 'Total amount must be greater than 0.')]
    private string $montant_total;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    #[Assert\Regex(pattern: '/^[+]?[0-9]{8,}$/', message: 'Phone number must be at least 8 digits.')]
    private ?string $phone_number = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Voyage::class)]
    #[ORM\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'Voyage is required.')]
    private Voyage $voyage;

    #[ORM\ManyToOne(targetEntity: Activite::class)]
    #[ORM\JoinColumn(name: 'id_activite', referencedColumnName: 'id_activite', nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'Activity is required.')]
    private Activite $activite;

    public function getIdReservationActivite(): int
    {
        return $this->id_reservation_activite;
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

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getVoyage(): Voyage
    {
        return $this->voyage;
    }

    public function setVoyage(Voyage $voyage): self
    {
        $this->voyage = $voyage;
        return $this;
    }

    public function getActivite(): Activite
    {
        return $this->activite;
    }

    public function setActivite(Activite $activite): self
    {
        $this->activite = $activite;
        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phone_number;
    }

    public function setPhoneNumber(?string $phone_number): self
    {
        $this->phone_number = $phone_number;
        return $this;
    }

    // Backward compatibility methods
    public function getIdUser(): ?int
    {
        return $this->user?->getId();
    }

    public function getIdVoyage(): int
    {
        return $this->voyage->getIdVoyage();
    }

    public function getIdActivite(): int
    {
        return $this->activite->getIdActivite();
    }
}
