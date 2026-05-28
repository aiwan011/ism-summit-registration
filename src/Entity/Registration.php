<?php

namespace App\Entity;

use App\Repository\RegistrationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RegistrationRepository::class)]
#[ORM\Table(name: 'registrations')]
class Registration
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    public const MEAL_STANDARD = 'standard';
    public const MEAL_VEGAN = 'vegan';
    public const MEAL_VEGETARIAN = 'vegetarian';
    public const MEAL_GLUTEN_FREE = 'gluten_free';
    public const MEAL_HALAL = 'halal';

    public const TITLE_DR = 'Dr.';
    public const TITLE_PROF = 'Prof.';
    public const TITLE_PROF_DR = 'Prof. Dr.';
    public const TITLE_NONE = '';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Summit::class, inversedBy: 'registrations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Summit $summit = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Please enter your first name.')]
    #[Assert\Length(max: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Please enter your last name.')]
    #[Assert\Length(max: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Please enter your email address.')]
    #[Assert\Email(message: 'Please enter a valid email address.')]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $company = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $jobTitle = null;

    #[ORM\Column(length: 20)]
    private string $mealPreference = self::MEAL_STANDARD;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $dietaryNotes = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $specialRequirements = null;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_CONFIRMED;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $ticketNumber = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $registeredAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Column]
    private bool $newsletterConsent = false;

    #[ORM\Column]
    private bool $dataProtectionConsent = false;

    public function __construct()
    {
        $this->registeredAt = new \DateTime();
        $this->ticketNumber = $this->generateTicketNumber();
    }

    private function generateTicketNumber(): string
    {
        return 'ISM-' . strtoupper(substr(uniqid(), -8)) . '-' . date('Y');
    }

    public function getId(): ?int { return $this->id; }

    public function getSummit(): ?Summit { return $this->summit; }
    public function setSummit(?Summit $summit): static { $this->summit = $summit; return $this; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $title): static { $this->title = $title; return $this; }

    public function getFirstName(): ?string { return $this->firstName; }
    public function setFirstName(string $firstName): static { $this->firstName = $firstName; return $this; }

    public function getLastName(): ?string { return $this->lastName; }
    public function setLastName(string $lastName): static { $this->lastName = $lastName; return $this; }

    public function getFullName(): string
    {
        $parts = array_filter([$this->title, $this->firstName, $this->lastName]);
        return implode(' ', $parts);
    }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): static { $this->email = $email; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $company): static { $this->company = $company; return $this; }

    public function getJobTitle(): ?string { return $this->jobTitle; }
    public function setJobTitle(?string $jobTitle): static { $this->jobTitle = $jobTitle; return $this; }

    public function getMealPreference(): string { return $this->mealPreference; }
    public function setMealPreference(string $mealPreference): static { $this->mealPreference = $mealPreference; return $this; }

    public function getMealPreferenceLabel(): string
    {
        return match($this->mealPreference) {
            self::MEAL_VEGAN => 'Vegan',
            self::MEAL_VEGETARIAN => 'Vegetarian',
            self::MEAL_GLUTEN_FREE => 'Gluten-free',
            self::MEAL_HALAL => 'Halal',
            default => 'Standard',
        };
    }

    public function getDietaryNotes(): ?string { return $this->dietaryNotes; }
    public function setDietaryNotes(?string $dietaryNotes): static { $this->dietaryNotes = $dietaryNotes; return $this; }

    public function getSpecialRequirements(): ?string { return $this->specialRequirements; }
    public function setSpecialRequirements(?string $specialRequirements): static { $this->specialRequirements = $specialRequirements; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; $this->updatedAt = new \DateTime(); return $this; }

    public function getTicketNumber(): ?string { return $this->ticketNumber; }
    public function setTicketNumber(string $ticketNumber): static { $this->ticketNumber = $ticketNumber; return $this; }

    public function getRegisteredAt(): ?\DateTimeInterface { return $this->registeredAt; }
    public function setRegisteredAt(\DateTimeInterface $registeredAt): static { $this->registeredAt = $registeredAt; return $this; }

    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeInterface $updatedAt): static { $this->updatedAt = $updatedAt; return $this; }

    public function isNewsletterConsent(): bool { return $this->newsletterConsent; }
    public function setNewsletterConsent(bool $newsletterConsent): static { $this->newsletterConsent = $newsletterConsent; return $this; }

    public function isDataProtectionConsent(): bool { return $this->dataProtectionConsent; }
    public function setDataProtectionConsent(bool $dataProtectionConsent): static { $this->dataProtectionConsent = $dataProtectionConsent; return $this; }
}
