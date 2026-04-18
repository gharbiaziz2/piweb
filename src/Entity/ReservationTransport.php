<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'reservationtransport')]
class ReservationTransport
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_reservation_transport;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Reservation date is required.')]
    private \DateTimeInterface $date_reservation;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Status is required.')]
    #[Assert\Choice(choices: ['EN_ATTENTE', 'CONFIRMEE', 'ANNULEE'], message: 'Invalid status selected.')]
    private string $statut = 'EN_ATTENTE';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Total price is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    #[Assert\GreaterThan(value: 0, message: 'Total price must be greater than 0.')]
    private string $prix_total;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    #[Assert\Regex(pattern: '/^[+]?[0-9]{8,}$/', message: 'Phone number must be at least 8 digits.')]
    private ?string $phone_number = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reservationTransports')]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false)]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\ManyToMany(targetEntity: TransportLocal::class)]
    #[ORM\JoinTable(name: 'reservationtransport_transport')]
    #[ORM\JoinColumn(name: 'id_reservation_transport', referencedColumnName: 'id_reservation_transport')]
    #[ORM\InverseJoinColumn(name: 'id_transport', referencedColumnName: 'id_transport')]
    #[Assert\Count(min: 1, minMessage: 'At least one transport is required.')]
    private Collection $transports;

    public function __construct()
    {
        $this->transports = new ArrayCollection();
    }

    public function getIdReservationTransport(): int
    {
        return $this->id_reservation_transport;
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

    public function getTransports(): Collection
    {
        return $this->transports;
    }

    public function addTransport(TransportLocal $transport): self
    {
        if (!$this->transports->contains($transport)) {
            $this->transports->add($transport);
        }
        return $this;
    }

    public function removeTransport(TransportLocal $transport): self
    {
        $this->transports->removeElement($transport);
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

    // Backward compatibility
    public function getIdUser(): int
    {
        return $this->user->getId();
    }
}
