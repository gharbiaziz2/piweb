<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'forum_reaction_comment')]
#[ORM\UniqueConstraint(name: 'unique_comment_user_reaction', columns: ['id_user', 'id_comment'])]
class ForumReactionComment
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: ForumComment::class, inversedBy: 'reactions')]
    #[ORM\JoinColumn(name: 'id_comment', referencedColumnName: 'id_comment', onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'Forum comment is required.')]
    private ForumComment $comment;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank(message: 'Reaction is required.')]
    #[Assert\Choice(choices: [1, -1], message: 'Reaction must be 1 (like) or -1 (dislike).')]
    private int $reaction; // 1 for like, -1 for dislike

    public function getComment(): ForumComment
    {
        return $this->comment;
    }

    public function setComment(ForumComment $comment): self
    {
        $this->comment = $comment;
        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getIdUser(): ?int
    {
        return $this->user?->getId();
    }

    public function getReaction(): int
    {
        return $this->reaction;
    }

    public function setReaction(int $reaction): self
    {
        if (!in_array($reaction, [1, -1])) {
            throw new \InvalidArgumentException('Reaction must be 1 (like) or -1 (dislike)');
        }
        $this->reaction = $reaction;
        return $this;
    }

    public function isLike(): bool
    {
        return $this->reaction === 1;
    }

    public function isDislike(): bool
    {
        return $this->reaction === -1;
    }
}
