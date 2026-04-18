<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'programme_voyage')]
class ProgrammeVoyage
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_programme;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank(message: 'Day number is required.')]
    #[Assert\GreaterThanOrEqual(value: 1, message: 'Day number must be at least 1.')]
    private int $jour;

    #[ORM\Column(type: 'string', length: 150)]
    #[Assert\NotBlank(message: 'Title is required.')]
    #[Assert\Length(min: 3, minMessage: 'Title must be at least 3 characters.', max: 150, maxMessage: 'Title must not exceed 150 characters.')]
    private string $titre;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Description is required.')]
    #[Assert\Length(min: 10, minMessage: 'Description must be at least 10 characters.', max: 2000, maxMessage: 'Description must not exceed 2000 characters.')]
    private string $description;

    #[ORM\Column(type: 'string', length: 120)]
    #[Assert\NotBlank(message: 'Location is required.')]
    #[Assert\Length(min: 2, minMessage: 'Location must be at least 2 characters.', max: 120, maxMessage: 'Location must not exceed 120 characters.')]
    private string $lieu;

    #[ORM\Column(type: 'time')]
    #[Assert\NotBlank(message: 'Start time is required.')]
    private \DateTimeInterface $heure_debut;

    #[ORM\Column(type: 'time')]
    #[Assert\NotBlank(message: 'End time is required.')]
    private \DateTimeInterface $heure_fin;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\ManyToOne(targetEntity: Voyage::class, inversedBy: 'programmes')]
    #[ORM\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', nullable: false)]
    #[Assert\NotBlank(message: 'Voyage is required.')]
    private Voyage $voyage;

    public function __construct()
    {
        $this->jour = 1;
        $this->titre = '';
        $this->description = '';
        $this->lieu = '';
        $this->heure_debut = new \DateTime('00:00:00');
        $this->heure_fin = new \DateTime('00:00:00');
    }

    // Getters and Setters

    public function getIdProgramme(): int
    {
        return $this->id_programme;
    }

    public function getJour(): int
    {
        return $this->jour;
    }

    public function setJour(int $jour): self
    {
        $this->jour = $jour;
        return $this;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = $titre;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getLieu(): string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): self
    {
        $this->lieu = $lieu;
        return $this;
    }

    public function getHeureDebut(): \DateTimeInterface
    {
        return $this->heure_debut;
    }

    public function setHeureDebut(\DateTimeInterface $heure_debut): self
    {
        $this->heure_debut = $heure_debut;
        return $this;
    }

    public function getHeureFin(): \DateTimeInterface
    {
        return $this->heure_fin;
    }

    public function setHeureFin(\DateTimeInterface $heure_fin): self
    {
        $this->heure_fin = $heure_fin;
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

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }
}
