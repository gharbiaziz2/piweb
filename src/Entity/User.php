<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_user', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 120, unique: true)]
    #[Assert\Email(message: 'The email "{{ value }}" is not a valid email.')]
    #[Assert\NotBlank(message: 'Email is required.')]
    private string $email;

    #[ORM\Column(name: 'mot_de_passe', type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'Password is required.')]
    #[Assert\Length(min: 6, minMessage: 'Password must be at least 6 characters.')]
    private string $password;

    #[ORM\Column(name: 'prenom', type: 'string', length: 80)]
    #[Assert\NotBlank(message: 'First name is required.')]
    #[Assert\Length(min: 2, minMessage: 'First name must be at least 2 characters.')]
    private string $firstName;

    #[ORM\Column(name: 'nom', type: 'string', length: 80)]
    #[Assert\NotBlank(message: 'Last name is required.')]
    #[Assert\Length(min: 2, minMessage: 'Last name must be at least 2 characters.')]
    private string $lastName;

    #[ORM\Column(name: 'date_creation', type: 'date')]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    #[Assert\Regex(pattern: '/^[\d\s\+\-\(\)]*$/', message: 'Phone number is invalid.')]
    #[Assert\Length(min: 8, max: 30, minMessage: 'Phone number must be at least 8 characters.', maxMessage: 'Phone number must not exceed 30 characters.')]
    private ?string $telephone = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\Length(min: 5, minMessage: 'Address must be at least 5 characters.')]
    private ?string $adresse = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true, unique: true)]
    private ?string $google_id = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $google_avatar = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true, unique: true)]
    private ?string $reset_password_token = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $reset_password_expires_at = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\Length(min: 10, minMessage: 'Bio must be at least 10 characters.')]
    private ?string $bio = null;

    #[ORM\Column(type: 'string', length: 50, options: ['default' => 'CLIENT'])]
    private string $role = 'CLIENT';

    #[ORM\Column(type: 'string', length: 50, options: ['default' => 'ACTIVE'])]
    private string $statut = 'ACTIVE';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $bad_word_count = 0;

    #[ORM\OneToMany(targetEntity: ReservationVoyage::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $reservationVoyages;

    #[ORM\OneToMany(targetEntity: ReservationHotel::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $reservationHotels;

    #[ORM\OneToMany(targetEntity: ReservationChambre::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $reservationChambres;

    #[ORM\OneToMany(targetEntity: ReservationTransport::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $reservationTransports;

    #[ORM\OneToMany(targetEntity: ReservationActivite::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $reservationActivites;

    #[ORM\ManyToMany(targetEntity: Hotel::class, mappedBy: 'favoriteUsers')]
    private Collection $favoriteHotels;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->reservationVoyages = new ArrayCollection();
        $this->reservationHotels = new ArrayCollection();
        $this->reservationChambres = new ArrayCollection();
        $this->reservationTransports = new ArrayCollection();
        $this->reservationActivites = new ArrayCollection();
        $this->favoriteHotels = new ArrayCollection();
        $this->role = 'CLIENT';
        $this->statut = 'ACTIVE';
        $this->bad_word_count = 0;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): self
    {
        $this->firstName = $firstName;
        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): self
    {
        $this->lastName = $lastName;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;
        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): self
    {
        $this->adresse = $adresse;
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

    public function getGoogleId(): ?string
    {
        return $this->google_id;
    }

    public function setGoogleId(?string $googleId): self
    {
        $this->google_id = $googleId;
        return $this;
    }

    public function getGoogleAvatar(): ?string
    {
        return $this->google_avatar;
    }

    public function setGoogleAvatar(?string $googleAvatar): self
    {
        $this->google_avatar = $googleAvatar;
        return $this;
    }

    public function getResetPasswordToken(): ?string
    {
        return $this->reset_password_token;
    }

    public function setResetPasswordToken(?string $resetPasswordToken): self
    {
        $this->reset_password_token = $resetPasswordToken;
        return $this;
    }

    public function getResetPasswordExpiresAt(): ?\DateTimeInterface
    {
        return $this->reset_password_expires_at;
    }

    public function setResetPasswordExpiresAt(?\DateTimeInterface $resetPasswordExpiresAt): self
    {
        $this->reset_password_expires_at = $resetPasswordExpiresAt;
        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): self
    {
        $this->bio = $bio;
        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;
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

    public function getBadWordCount(): int
    {
        return $this->bad_word_count;
    }

    public function setBadWordCount(int $badWordCount): self
    {
        $this->bad_word_count = $badWordCount;
        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        // Map the role from database to Symfony role constants
        $roles = [];
        if ($this->role === 'ADMIN') {
            $roles[] = 'ROLE_ADMIN';
        } elseif ($this->role === 'GUIDE_TOURISTIQUE') {
            $roles[] = 'ROLE_GUIDE';
        } else {
            $roles[] = 'ROLE_USER';
        }
        return $roles;
    }

    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
    }

    public function getReservationVoyages(): Collection
    {
        return $this->reservationVoyages;
    }

    public function addReservationVoyage(ReservationVoyage $reservation): self
    {
        if (!$this->reservationVoyages->contains($reservation)) {
            $this->reservationVoyages->add($reservation);
            $reservation->setUser($this);
        }
        return $this;
    }

    public function removeReservationVoyage(ReservationVoyage $reservation): self
    {
        if ($this->reservationVoyages->removeElement($reservation)) {
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }
        return $this;
    }

    public function getReservationHotels(): Collection
    {
        return $this->reservationHotels;
    }

    public function addReservationHotel(ReservationHotel $reservation): self
    {
        if (!$this->reservationHotels->contains($reservation)) {
            $this->reservationHotels->add($reservation);
            $reservation->setUser($this);
        }
        return $this;
    }

    public function removeReservationHotel(ReservationHotel $reservation): self
    {
        if ($this->reservationHotels->removeElement($reservation)) {
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }
        return $this;
    }

    public function getReservationChambres(): Collection
    {
        return $this->reservationChambres;
    }

    public function addReservationChambre(ReservationChambre $reservation): self
    {
        if (!$this->reservationChambres->contains($reservation)) {
            $this->reservationChambres->add($reservation);
            $reservation->setUser($this);
        }
        return $this;
    }

    public function removeReservationChambre(ReservationChambre $reservation): self
    {
        if ($this->reservationChambres->removeElement($reservation)) {
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }
        return $this;
    }

    public function getReservationTransports(): Collection
    {
        return $this->reservationTransports;
    }

    public function addReservationTransport(ReservationTransport $reservation): self
    {
        if (!$this->reservationTransports->contains($reservation)) {
            $this->reservationTransports->add($reservation);
            $reservation->setUser($this);
        }
        return $this;
    }

    public function removeReservationTransport(ReservationTransport $reservation): self
    {
        if ($this->reservationTransports->removeElement($reservation)) {
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }
        return $this;
    }

    public function getFavoriteHotels(): Collection
    {
        return $this->favoriteHotels;
    }

    public function addFavoriteHotel(Hotel $hotel): self
    {
        if (!$this->favoriteHotels->contains($hotel)) {
            $this->favoriteHotels->add($hotel);
            $hotel->addFavoriteUser($this);
        }
        return $this;
    }

    public function removeFavoriteHotel(Hotel $hotel): self
    {
        if ($this->favoriteHotels->removeElement($hotel)) {
            $hotel->removeFavoriteUser($this);
        }
        return $this;
    }

    public function getReservationActivites(): Collection
    {
        return $this->reservationActivites;
    }

    public function addReservationActivite(ReservationActivite $reservation): self
    {
        if (!$this->reservationActivites->contains($reservation)) {
            $this->reservationActivites->add($reservation);
            $reservation->setUser($this);
        }
        return $this;
    }

    public function removeReservationActivite(ReservationActivite $reservation): self
    {
        if ($this->reservationActivites->removeElement($reservation)) {
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }
        return $this;
    }
}
