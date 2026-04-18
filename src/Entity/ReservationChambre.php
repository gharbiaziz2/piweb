<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'reservation_chambre')]
class ReservationChambre
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_reservation_chambre;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Check-in date is required.')]
    private \DateTimeInterface $date_checkin;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Check-out date is required.')]
    private \DateTimeInterface $date_checkout;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Total price is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    #[Assert\GreaterThan(value: 0, message: 'Total price must be greater than 0.')]
    private string $prix_total;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, options: ['default' => 0])]
    #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'Discount must be between 0 and 100 percent.')]
    private string $discount = '0.00';

    #[ORM\Column(type: 'datetime', nullable: true)]
    #[Assert\NotBlank(message: 'Reservation date is required.')]
    private ?\DateTimeInterface $date_reservation = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    #[Assert\Choice(choices: ['confirmée', 'en attente', 'annulée'], message: 'Invalid status selected.')]
    private ?string $statut = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reservationChambres')]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false)]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: HotelChambre::class, inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'id_chambre', referencedColumnName: 'id_chambre', nullable: false)]
    #[Assert\NotBlank(message: 'Room is required.')]
    private HotelChambre $chambre;

    public function __construct()
    {
        $this->date_reservation = new \DateTime();
        $this->statut = 'confirmée';
    }

    public function getIdReservationChambre(): int
    {
        return $this->id_reservation_chambre;
    }

    public function getDateCheckin(): \DateTimeInterface
    {
        return $this->date_checkin;
    }

    public function setDateCheckin(\DateTimeInterface $date_checkin): self
    {
        $this->date_checkin = $date_checkin;
        return $this;
    }

    public function getDateCheckout(): \DateTimeInterface
    {
        return $this->date_checkout;
    }

    public function setDateCheckout(\DateTimeInterface $date_checkout): self
    {
        $this->date_checkout = $date_checkout;
        return $this;
    }

    public function getPrixTotal(): string
    {
        return $this->prix_total;
    }

    public function setPrixTotal(string $prix_total): self
    {
        $this->prix_total = $prix_total;
        return $this;
    }

    public function getDiscount(): string
    {
        return $this->discount;
    }

    public function setDiscount(string $discount): self
    {
        $this->discount = $discount;
        return $this;
    }

    public function getDateReservation(): ?\DateTimeInterface
    {
        return $this->date_reservation;
    }

    public function setDateReservation(?\DateTimeInterface $date_reservation): self
    {
        $this->date_reservation = $date_reservation;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): self
    {
        $this->statut = $statut;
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

    public function getChambre(): HotelChambre
    {
        return $this->chambre;
    }

    public function setChambre(HotelChambre $chambre): self
    {
        $this->chambre = $chambre;
        return $this;
    }
}
