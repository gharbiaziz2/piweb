<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'notification')]
class Notification
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id_notification;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_user', referencedColumnName: 'id_user', nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotBlank(message: 'User is required.')]
    private User $user;

    #[ORM\Column(type: 'string', length: 500)]
    #[Assert\NotBlank(message: 'Notification message is required.')]
    #[Assert\Length(min: 5, minMessage: 'Message must be at least 5 characters.', max: 500, maxMessage: 'Message must not exceed 500 characters.')]
    private string $message;

    #[ORM\Column(type: 'datetime')]
    #[Assert\NotBlank(message: 'Creation date is required.')]
    private \DateTimeInterface $date_creation;

    #[ORM\Column(type: 'boolean')]
    private bool $lu = false;

    public function getIdNotification(): int
    {
        return $this->id_notification;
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

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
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

    public function isLu(): bool
    {
        return $this->lu;
    }

    public function setLu(bool $lu): self
    {
        $this->lu = $lu;
        return $this;
    }
}
