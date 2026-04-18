<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'activite')]
class Activite
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_activite;

    #[ORM\Column(type: 'string', length: 150)]
    #[Assert\NotBlank(message: 'Activity name is required.')]
    #[Assert\Length(min: 3, minMessage: 'Activity name must be at least 3 characters.', max: 150, maxMessage: 'Activity name must not exceed 150 characters.')]
    private string $nom;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Description must not exceed 255 characters.')]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Activity price is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    private string $prix;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank(message: 'Activity duration is required.')]
    #[Assert\GreaterThanOrEqual(value: 1, message: 'Duration must be at least 1 minute.')]
    private int $duree;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $date_activite = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $photo = null;

    #[ORM\ManyToMany(targetEntity: Voyage::class, inversedBy: 'activites')]
    #[ORM\JoinTable(name: 'voyage_activite')]
    #[ORM\JoinColumn(name: 'id_activite', referencedColumnName: 'id_activite', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', onDelete: 'CASCADE')]
    private Collection $voyages;

    #[ORM\OneToMany(targetEntity: ReservationActivite::class, mappedBy: 'activite', cascade: ['remove'])]
    private Collection $reservations;

    public function __construct()
    {
        $this->voyages = new ArrayCollection();
        $this->reservations = new ArrayCollection();
    }

    public function getIdActivite(): int
    {
        return $this->id_activite;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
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

    public function getDuree(): int
    {
        return $this->duree;
    }

    public function setDuree(int $duree): self
    {
        $this->duree = $duree;
        return $this;
    }

    public function getDateActivite(): ?\DateTimeInterface
    {
        return $this->date_activite;
    }

    public function setDateActivite(?\DateTimeInterface $date_activite): self
    {
        $this->date_activite = $date_activite;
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

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;
        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): self
    {
        $this->photo = $photo;
        return $this;
    }

    public function getVoyages(): Collection
    {
        return $this->voyages;
    }

    public function addVoyage(Voyage $voyage): self
    {
        if (!$this->voyages->contains($voyage)) {
            $this->voyages->add($voyage);
            $voyage->addActivite($this);
        }

        return $this;
    }

    public function removeVoyage(Voyage $voyage): self
    {
        $this->voyages->removeElement($voyage);
        return $this;
    }

    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(ReservationActivite $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setActivite($this);
        }
        return $this;
    }

    public function removeReservation(ReservationActivite $reservation): self
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getActivite() === $this) {
                $reservation->setActivite(null);
            }
        }
        return $this;
    }
}
