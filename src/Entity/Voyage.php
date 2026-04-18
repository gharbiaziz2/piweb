<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'voyage')]
class Voyage
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_voyage;

    #[ORM\Column(type: 'string', length: 80)]
    #[Assert\NotBlank(message: 'Voyage type is required.')]
    #[Assert\Length(min: 3, minMessage: 'Voyage type must be at least 3 characters.', max: 80, maxMessage: 'Voyage type must not exceed 80 characters.')]
    private string $type_voyage;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Departure date is required.')]
    private \DateTimeInterface $date_depart;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Return date is required.')]
    private \DateTimeInterface $date_retour;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Price is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    private string $prix;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank(message: 'Available places is required.')]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'Available places must be 0 or greater.')]
    private int $places_disponibles;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Status is required.')]
    private string $statut;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_guide', referencedColumnName: 'id_user', nullable: false)]
    #[Assert\NotBlank(message: 'Guide is required.')]
    private User $guide;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $image = null;

    #[ORM\ManyToMany(targetEntity: Activite::class, mappedBy: 'voyages')]
    private Collection $activites;

    #[ORM\ManyToMany(targetEntity: Destination::class, inversedBy: 'voyages')]
    #[ORM\JoinTable(
        name: 'voyage_destination',
        joinColumns: [new \Doctrine\ORM\Mapping\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage')],
        inverseJoinColumns: [new \Doctrine\ORM\Mapping\JoinColumn(name: 'id_destination', referencedColumnName: 'id_destination')]
    )]
    private Collection $destinations;

    #[ORM\OneToMany(targetEntity: ReservationVoyage::class, mappedBy: 'voyage', cascade: ['remove'])]
    private Collection $reservations;

    #[ORM\OneToMany(targetEntity: ProgrammeVoyage::class, mappedBy: 'voyage', cascade: ['remove'], orphanRemoval: true)]
    private Collection $programmes;

    public function __construct()
    {
        $this->activites = new ArrayCollection();
        $this->destinations = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->programmes = new ArrayCollection();
        $this->type_voyage = '';
        $this->date_depart = new \DateTime();
        $this->date_retour = new \DateTime();
        $this->prix = '0.00';
        $this->places_disponibles = 0;
        $this->statut = 'visible';
        $this->image = null;
    }

    public function getIdVoyage(): int
    {
        return $this->id_voyage;
    }

    public function getTypeVoyage(): string
    {
        return $this->type_voyage;
    }

    public function setTypeVoyage(string $type_voyage): self
    {
        $this->type_voyage = $type_voyage;
        return $this;
    }

    public function getDateDepart(): \DateTimeInterface
    {
        return $this->date_depart;
    }

    public function setDateDepart(\DateTimeInterface $date_depart): self
    {
        $this->date_depart = $date_depart;
        return $this;
    }

    public function getDateRetour(): \DateTimeInterface
    {
        return $this->date_retour;
    }

    public function setDateRetour(\DateTimeInterface $date_retour): self
    {
        $this->date_retour = $date_retour;
        return $this;
    }

    public function getPrix(): string
    {
        return $this->prix;
    }

    public function setPrix(string $prix): self
    {
        $this->prix = $prix;
        return $this;
    }

    public function getPlacesDisponibles(): int
    {
        return $this->places_disponibles;
    }

    public function setPlacesDisponibles(int $places_disponibles): self
    {
        $this->places_disponibles = $places_disponibles;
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

    public function getIdGuide(): ?int
    {
        return $this->guide?->getId();
    }

    public function getGuide(): User
    {
        return $this->guide;
    }

    public function setGuide(User $guide): self
    {
        $this->guide = $guide;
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

    public function getActivites(): Collection
    {
        return $this->activites;
    }

    public function addActivite(Activite $activite): self
    {
        if (!$this->activites->contains($activite)) {
            $this->activites->add($activite);
        }
        return $this;
    }

    public function removeActivite(Activite $activite): self
    {
        $this->activites->removeElement($activite);
        return $this;
    }

    public function getDestinations(): Collection
    {
        return $this->destinations;
    }

    public function addDestination(Destination $destination): self
    {
        if (!$this->destinations->contains($destination)) {
            $this->destinations->add($destination);
        }
        return $this;
    }

    public function removeDestination(Destination $destination): self
    {
        $this->destinations->removeElement($destination);
        return $this;
    }

    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(ReservationVoyage $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setVoyage($this);
        }
        return $this;
    }

    public function removeReservation(ReservationVoyage $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getVoyage() === $this) {
                $reservation->setVoyage(null);
            }
        }
        return $this;
    }

    public function getProgrammes(): Collection
    {
        return $this->programmes;
    }

    public function addProgramme(ProgrammeVoyage $programme): self
    {
        if (!$this->programmes->contains($programme)) {
            $this->programmes->add($programme);
            $programme->setVoyage($this);
        }
        return $this;
    }

    public function removeProgramme(ProgrammeVoyage $programme): self
    {
        if ($this->programmes->removeElement($programme)) {
            if ($programme->getVoyage() === $this) {
                $programme->setVoyage(null);
            }
        }
        return $this;
    }
}
