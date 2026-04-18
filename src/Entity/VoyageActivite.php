<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'voyage_activite')]
class VoyageActivite
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Voyage::class)]
    #[ORM\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'Voyage is required.')]
    private Voyage $voyage;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Activite::class)]
    #[ORM\JoinColumn(name: 'id_activite', referencedColumnName: 'id_activite', onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'Activity is required.')]
    private Activite $activite;

    public function getVoyage(): Voyage
    {
        return $this->voyage;
    }

    public function setVoyage(Voyage $voyage): self
    {
        $this->voyage = $voyage;
        return $this;
    }

    public function getActivite(): Activite
    {
        return $this->activite;
    }

    public function setActivite(Activite $activite): self
    {
        $this->activite = $activite;
        return $this;
    }
}
