<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'forum_comment')]
class ForumComment
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private ?int $id_comment = null;

    #[ORM\ManyToOne(targetEntity: Forum::class, inversedBy: 'comments')]
    #[ORM\JoinColumn(name: 'id_forum', referencedColumnName: 'id_forum', onDelete: 'CASCADE', nullable: true)]
    private ?Forum $forum = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false)]
    private ?User $user = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Comment is required.')]
    #[Assert\Length(min: 2, minMessage: 'Comment must be at least 2 characters.', max: 5000, maxMessage: 'Comment must not exceed 5000 characters.')]
    private string $contenu;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $date_creation;

    #[ORM\OneToMany(targetEntity: ForumReactionComment::class, mappedBy: 'comment', cascade: ['remove'])]
    private Collection $reactions;

    public function __construct()
    {
        $this->reactions = new ArrayCollection();
        $this->date_creation = new \DateTime();
    }

    public function getIdComment(): ?int
    {
        return $this->id_comment;
    }

    public function getForum(): ?Forum
    {
        return $this->forum;
    }

    public function setForum(?Forum $forum): self
    {
        $this->forum = $forum;
        return $this;
    }

    public function getIdForum(): ?int
    {
        return $this->forum?->getIdForum();
    }

    public function setIdForum(int $id_forum): self
    {
        // For compatibility with old code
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

    public function getIdUser(): ?int
    {
        return $this->user?->getId();
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): self
    {
        $this->contenu = $contenu;
        return $this;
    }

    public function getDateCreation(): \DateTimeInterface
    {
        return $this->date_creation;
    }

    public function setDateCreation(\DateTimeInterface $date_creation): self
    {
        $this->date_creation = $date_creation;
        return $this;
    }

    public function getReactions(): Collection
    {
        return $this->reactions;
    }

    public function addReaction(ForumReactionComment $reaction): self
    {
        if (!$this->reactions->contains($reaction)) {
            $this->reactions->add($reaction);
            $reaction->setComment($this);
        }
        return $this;
    }

    public function removeReaction(ForumReactionComment $reaction): self
    {
        $this->reactions->removeElement($reaction);
        return $this;
    }

    public function getLikeCount(): int
    {
        return $this->reactions->filter(fn(ForumReactionComment $r) => $r->getReaction() === 1)->count();
    }

    public function getDislikeCount(): int
    {
        return $this->reactions->filter(fn(ForumReactionComment $r) => $r->getReaction() === -1)->count();
    }

    public function getDateEnvoi(): \DateTimeInterface
    {
        return $this->date_creation;
    }

    public function setDateEnvoi(\DateTimeInterface $date): self
    {
        $this->date_creation = $date;
        return $this;
    }
}
