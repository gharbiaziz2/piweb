<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'transportlocal')]
class TransportLocal
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_transport;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Company name is required.')]
    #[Assert\Length(min: 3, minMessage: 'Company name must be at least 3 characters.', max: 120, maxMessage: 'Company name must not exceed 120 characters.')]
    private string $compagnie;

    #[ORM\Column(type: 'string', length: 50)]
    #[Assert\NotBlank(message: 'Transport type is required.')]
    #[Assert\Choice(choices: ['BUS', 'TRAIN', 'AVION', 'BATEAU', 'VOITURE'], message: 'Invalid transport type selected.')]
    private string $type_transport;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Departure country is required.')]
    #[Assert\Length(min: 2, minMessage: 'Departure country must be at least 2 characters.', max: 120, maxMessage: 'Departure country must not exceed 120 characters.')]
    private string $pays_depart;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Arrival country is required.')]
    #[Assert\Length(min: 2, minMessage: 'Arrival country must be at least 2 characters.', max: 120, maxMessage: 'Arrival country must not exceed 120 characters.')]
    private string $pays_arrivee;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Departure date is required.')]
    private \DateTimeInterface $date_depart;

    #[ORM\Column(type: 'date')]
    #[Assert\NotBlank(message: 'Return date is required.')]
    private \DateTimeInterface $date_retour;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Price is required.')]
    #[Assert\Regex(pattern: '/^\d+(\.\d{1,2})?$/', message: 'Price must be a valid number with up to 2 decimal places.')]
    #[Assert\GreaterThan(value: 0, message: 'Price must be greater than 0.')]
    private string $prix;

    #[ORM\ManyToOne(targetEntity: Voyage::class)]
    #[ORM\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'Voyage is required.')]
    private ?Voyage $voyage = null;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank(message: 'Number of places is required.')]
    #[Assert\GreaterThanOrEqual(value: 1, message: 'Number of places must be at least 1.')]
    private int $nbr_places = 10;

    #[ORM\ManyToMany(targetEntity: ReservationTransport::class, mappedBy: 'transports')]
    private Collection $reservations;

    public function __construct()
    {
        $this->compagnie = '';
        $this->type_transport = '';
        $this->pays_depart = '';
        $this->pays_arrivee = '';
        $this->prix = '0.00';
        $this->nbr_places = 10;
        $this->date_depart = new \DateTime();
        $this->date_retour = new \DateTime();
        $this->voyage = null;
        $this->reservations = new ArrayCollection();
    }

    public function getIdTransport(): int
    {
        return $this->id_transport;
    }

    public function getCompagnie(): string
    {
        return $this->compagnie;
    }

    public function setCompagnie(string $compagnie): self
    {
        $this->compagnie = $compagnie;
        return $this;
    }

    public function getTypeTransport(): string
    {
        return $this->type_transport;
    }

    public function setTypeTransport(string $type_transport): self
    {
        $this->type_transport = $type_transport;
        return $this;
    }

    public function getPaysDepart(): string
    {
        return $this->pays_depart;
    }

    public function setPaysDepart(string $pays_depart): self
    {
        $this->pays_depart = $pays_depart;
        return $this;
    }

    public function getPaysArrivee(): string
    {
        return $this->pays_arrivee;
    }

    public function setPaysArrivee(string $pays_arrivee): self
    {
        $this->pays_arrivee = $pays_arrivee;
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

    public function getVoyage(): ?Voyage
    {
        return $this->voyage;
    }

    public function setVoyage(?Voyage $voyage): self
    {
        $this->voyage = $voyage;
        return $this;
    }

    public function getNbrPlaces(): int
    {
        return $this->nbr_places;
    }

    public function setNbrPlaces(int $nbr_places): self
    {
        $this->nbr_places = $nbr_places;
        return $this;
    }

    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    // Backward compatibility method
    public function getIdVoyage(): int
    {
        return $this->voyage->getIdVoyage();
    }
}
