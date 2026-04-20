<?php

namespace App\Entity;

use App\Entity\Concerns\SoftDeletable;
use App\Repository\CompanyRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CompanyRepository::class)]
#[ORM\Table(name: 'company')]
class Company
{
    use SoftDeletable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $nit = '';

    #[ORM\Column(length: 200)]
    private string $name = '';

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $legalRepresentative = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $practicesContactName = null;

    #[ORM\Column(nullable: true)]
    private ?int $studentCapacity = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $sector = null;

    #[ORM\Column(length: 20, options: ['default' => 'active'])]
    private string $status = 'active';

    // Getters y setters
    public function getId(): ?int { return $this->id; }

    public function getNit(): string { return $this->nit; }
    public function setNit(string $nit): self { $this->nit = $nit; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): self { $this->address = $address; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): self { $this->city = $city; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): self { $this->phone = $phone; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): self { $this->email = $email; return $this; }

    public function getLegalRepresentative(): ?string { return $this->legalRepresentative; }
    public function setLegalRepresentative(?string $legalRepresentative): self { $this->legalRepresentative = $legalRepresentative; return $this; }

    public function getPracticesContactName(): ?string { return $this->practicesContactName; }
    public function setPracticesContactName(?string $practicesContactName): self { $this->practicesContactName = $practicesContactName; return $this; }

    public function getStudentCapacity(): ?int { return $this->studentCapacity; }
    public function setStudentCapacity(?int $studentCapacity): self { $this->studentCapacity = $studentCapacity; return $this; }

    public function getSector(): ?string { return $this->sector; }
    public function setSector(?string $sector): self { $this->sector = $sector; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
}