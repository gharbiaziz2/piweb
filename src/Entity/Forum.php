<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'forum')]
class Forum
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private ?int $id_forum = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\NotBlank(message: 'Forum title is required.')]
    #[Assert\Length(min: 5, minMessage: 'Title must be at least 5 characters.', max: 255, maxMessage: 'Title must not exceed 255 characters.')]
    private ?string $titre = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(message: 'Forum content is required.')]
    #[Assert\Length(min: 10, minMessage: 'Content must be at least 10 characters.', max: 5000, maxMessage: 'Content must not exceed 5000 characters.')]
    private ?string $contenu = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $date_envoi;

    #[ORM\Column(type: 'string', length: 50, nullable: true, options: ['default' => 'ACTIVE'])]
    private ?string $status = 'ACTIVE';

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Voyage::class)]
    #[ORM\JoinColumn(name: 'id_voyage', referencedColumnName: 'id_voyage', nullable: true, onDelete: 'SET NULL')]
    private ?Voyage $voyage = null;

    #[ORM\OneToMany(targetEntity: ForumComment::class, mappedBy: 'forum', cascade: ['remove'])]
    private Collection $comments;

    #[ORM\OneToMany(targetEntity: ForumReaction::class, mappedBy: 'forum', cascade: ['remove'])]
    private Collection $reactions;

    public function __construct()
    {
        $this->comments = new ArrayCollection();
        $this->reactions = new ArrayCollection();
        $this->date_envoi = new \DateTime();
    }

    public function getIdForum(): ?int
    {
        return $this->id_forum;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(?string $contenu): self
    {
        $this->contenu = $contenu;
        return $this;
    }

    public function getDateEnvoi(): \DateTimeInterface
    {
        return $this->date_envoi;
    }

    public function setDateEnvoi(\DateTimeInterface $date_envoi): self
    {
        $this->date_envoi = $date_envoi;
        return $this;
    }

    public function getIdUser(): ?int
    {
        return $this->user?->getId();
    }

    public function setIdUser(int $id_user): self
    {
        // For backward compatibility with old code
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getIdVoyage(): ?int
    {
        return $this->voyage?->getIdVoyage();
    }

    public function setIdVoyage(int $id_voyage): self
    {
        // For backward compatibility with old code
        return $this;
    }

    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(ForumComment $comment): self
    {
        if (!$this->comments->contains($comment)) {
            $this->comments->add($comment);
            $comment->setForum($this);
        }
        return $this;
    }

    public function removeComment(ForumComment $comment): self
    {
        $this->comments->removeElement($comment);
        return $this;
    }

    public function getReactions(): Collection
    {
        return $this->reactions;
    }

    public function addReaction(ForumReaction $reaction): self
    {
        if (!$this->reactions->contains($reaction)) {
            $this->reactions->add($reaction);
            $reaction->setForum($this);
        }
        return $this;
    }

    public function removeReaction(ForumReaction $reaction): self
    {
        $this->reactions->removeElement($reaction);
        return $this;
    }

    public function getLikeCount(): int
    {
        return $this->reactions->filter(fn(ForumReaction $r) => $r->getReaction() === 1)->count();
    }

    public function getDislikeCount(): int
    {
        return $this->reactions->filter(fn(ForumReaction $r) => $r->getReaction() === -1)->count();
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): self
    {
        $this->titre = $titre;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;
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

    public function getDateCreation(): \DateTimeInterface
    {
        return $this->date_envoi;
    }

    public function setDateCreation(\DateTimeInterface $date): self
    {
        $this->date_envoi = $date;
        return $this;
    }
}
