<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'reservationhotel')]
class ReservationHotel
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_reservation_hotel;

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

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reservationHotels')]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false)]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Hotel::class, inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'id_hotel', referencedColumnName: 'id_hotel', nullable: false)]
    #[Assert\NotBlank(message: 'Hotel is required.')]
    private Hotel $hotel;

    public function getIdReservationHotel(): int
    {
        return $this->id_reservation_hotel;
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

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getHotel(): Hotel
    {
        return $this->hotel;
    }

    public function setHotel(Hotel $hotel): self
    {
        $this->hotel = $hotel;
        return $this;
    }

    // Backward compatibility
    public function getIdUser(): int
    {
        return $this->user->getId();
    }

    public function getIdHotel(): int
    {
        return $this->hotel->getIdHotel();
    }
}
