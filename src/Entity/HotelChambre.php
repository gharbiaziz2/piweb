<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'hotel_chambre')]
class HotelChambre
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_chambre;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Room number is required.')]
    #[Assert\Length(min: 1, minMessage: 'Room number must be at least 1 character.', max: 50, maxMessage: 'Room number must not exceed 50 characters.')]
    private string $numero_chambre;

    #[ORM\Column(type: 'string', length: 100)]
    #[Assert\NotBlank(message: 'Room type is required.')]
    #[Assert\Length(min: 3, minMessage: 'Room type must be at least 3 characters.', max: 100, maxMessage: 'Room type must not exceed 100 characters.')]
    private string $type_chambre;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Room price is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    #[Assert\GreaterThan(value: 0, message: 'Price must be greater than 0.')]
    private string $prix_chambre;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Description must not exceed 255 characters.')]
    private ?string $description = null;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => true])]
    private bool $disponible = true;

    #[ORM\ManyToOne(targetEntity: Hotel::class, inversedBy: 'chambres')]
    #[ORM\JoinColumn(name: 'id_hotel', referencedColumnName: 'id_hotel', nullable: false)]
    #[Assert\NotBlank(message: 'Hotel is required.')]
    private Hotel $hotel;

    #[ORM\OneToMany(targetEntity: ReservationChambre::class, mappedBy: 'chambre', cascade: ['remove'])]
    private Collection $reservations;

    public function __construct()
    {
        $this->disponible = true;
        $this->reservations = new ArrayCollection();
    }

    public function getIdChambre(): int
    {
        return $this->id_chambre;
    }

    public function getNumeroChambre(): string
    {
        return $this->numero_chambre;
    }

    public function setNumeroChambre(string $numero_chambre): self
    {
        $this->numero_chambre = $numero_chambre;
        return $this;
    }

    public function getTypeChambre(): string
    {
        return $this->type_chambre;
    }

    public function setTypeChambre(string $type_chambre): self
    {
        $this->type_chambre = $type_chambre;
        return $this;
    }

    public function getPrixChambre(): string
    {
        return $this->prix_chambre;
    }

    public function setPrixChambre(string $prix_chambre): self
    {
        $this->prix_chambre = $prix_chambre;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }

    public function isDisponible(): bool
    {
        return $this->disponible;
    }

    public function setDisponible(bool $disponible): self
    {
        $this->disponible = $disponible;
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

    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(ReservationChambre $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setChambre($this);
        }
        return $this;
    }

    public function removeReservation(ReservationChambre $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getChambre() === $this) {
                $reservation->setChambre(null);
            }
        }
        return $this;
    }
}
