<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'destination')]
class Destination
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_destination;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Departure country is required.')]
    #[Assert\Length(min: 2, minMessage: 'Departure country must be at least 2 characters.', max: 120, maxMessage: 'Departure country must not exceed 120 characters.')]
    private string $pays_depart;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Arrival country is required.')]
    #[Assert\Length(min: 2, minMessage: 'Arrival country must be at least 2 characters.', max: 120, maxMessage: 'Arrival country must not exceed 120 characters.')]
    private string $pays_arrivee;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Description must not exceed 255 characters.')]
    private ?string $description = null;

    #[ORM\ManyToMany(targetEntity: Voyage::class, mappedBy: 'destinations')]
    private Collection $voyages;

    public function __construct()
    {
        $this->voyages = new ArrayCollection();
        $this->pays_depart = '';
        $this->pays_arrivee = '';
        $this->description = null;
    }

    public function getIdDestination(): int
    {
        return $this->id_destination;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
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
            $voyage->addDestination($this);
        }
        return $this;
    }

    public function removeVoyage(Voyage $voyage): self
    {
        if ($this->voyages->removeElement($voyage)) {
            $voyage->removeDestination($this);
        }
        return $this;
    }
}
