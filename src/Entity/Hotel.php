<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'hotel')]
class Hotel
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_hotel;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Hotel name is required.')]
    #[Assert\Length(min: 3, minMessage: 'Hotel name must be at least 3 characters.', max: 120, maxMessage: 'Hotel name must not exceed 120 characters.')]
    private string $nom;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Country is required.')]
    #[Assert\Length(min: 2, minMessage: 'Country must be at least 2 characters.', max: 120, maxMessage: 'Country must not exceed 120 characters.')]
    private string $pays;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'City is required.')]
    #[Assert\Length(min: 2, minMessage: 'City must be at least 2 characters.', max: 120, maxMessage: 'City must not exceed 120 characters.')]
    private string $ville;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Price per night is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    private string $prix_nuit;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Description must not exceed 255 characters.')]
    private ?string $description = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Assert\Range(min: -180, max: 180, notInRangeMessage: 'Longitude must be between -180 and 180.')]
    private ?float $longitude = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Assert\Range(min: -90, max: 90, notInRangeMessage: 'Latitude must be between -90 and 90.')]
    private ?float $latitude = null;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $image = null;

    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'favoriteHotels')]
    #[ORM\JoinTable(name: 'favorite_hotel')]
    #[ORM\JoinColumn(name: 'id_hotel', referencedColumnName: 'id_hotel')]
    #[ORM\InverseJoinColumn(name: 'id_user', referencedColumnName: 'id_user')]
    private Collection $favoriteUsers;

    #[ORM\OneToMany(targetEntity: ReservationHotel::class, mappedBy: 'hotel', cascade: ['remove'])]
    private Collection $reservations;

    #[ORM\OneToMany(targetEntity: HotelChambre::class, mappedBy: 'hotel', cascade: ['remove'], orphanRemoval: true)]
    private Collection $chambres;

    #[ORM\OneToMany(targetEntity: HotelReaction::class, mappedBy: 'hotel', cascade: ['remove'], orphanRemoval: true)]
    private Collection $reactions;

    public function __construct()
    {
        $this->favoriteUsers = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->chambres = new ArrayCollection();
        $this->reactions = new ArrayCollection();
    }

    public function getIdHotel(): int
    {
        return $this->id_hotel;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPays(): string
    {
        return $this->pays;
    }

    public function setPays(string $pays): self
    {
        $this->pays = $pays;
        return $this;
    }

    public function getVille(): string
    {
        return $this->ville;
    }

    public function setVille(string $ville): self
    {
        $this->ville = $ville;
        return $this;
    }

    public function getPrixNuit(): string
    {
        return $this->prix_nuit;
    }

    public function setPrixNuit(string $prix_nuit): self
    {
        $this->prix_nuit = $prix_nuit;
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

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;
        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): self
    {
        $this->latitude = $latitude;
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

    public function getFavoriteUsers(): Collection
    {
        return $this->favoriteUsers;
    }

    public function addFavoriteUser(User $user): self
    {
        if (!$this->favoriteUsers->contains($user)) {
            $this->favoriteUsers->add($user);
        }
        return $this;
    }

    public function removeFavoriteUser(User $user): self
    {
        $this->favoriteUsers->removeElement($user);
        return $this;
    }

    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(ReservationHotel $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setHotel($this);
        }
        return $this;
    }

    public function removeReservation(ReservationHotel $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getHotel() === $this) {
                $reservation->setHotel(null);
            }
        }
        return $this;
    }

    public function getChambres(): Collection
    {
        return $this->chambres;
    }

    public function addChambre(HotelChambre $chambre): self
    {
        if (!$this->chambres->contains($chambre)) {
            $this->chambres->add($chambre);
            $chambre->setHotel($this);
        }
        return $this;
    }

    public function removeChambre(HotelChambre $chambre): self
    {
        if ($this->chambres->removeElement($chambre)) {
            if ($chambre->getHotel() === $this) {
                $chambre->setHotel(null);
            }
        }
        return $this;
    }

    public function getReactions(): Collection
    {
        return $this->reactions;
    }

    public function addReaction(HotelReaction $reaction): self
    {
        if (!$this->reactions->contains($reaction)) {
            $this->reactions->add($reaction);
            $reaction->setHotel($this);
        }

        return $this;
    }

    public function removeReaction(HotelReaction $reaction): self
    {
        $this->reactions->removeElement($reaction);

        return $this;
    }

    public function getLikeCount(): int
    {
        return $this->reactions->filter(fn (HotelReaction $reaction) => $reaction->getReaction() === 1)->count();
    }

    public function getDislikeCount(): int
    {
        return $this->reactions->filter(fn (HotelReaction $reaction) => $reaction->getReaction() === -1)->count();
    }
}
