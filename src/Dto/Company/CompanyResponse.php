<?php

declare(strict_types=1);

namespace App\Dto\Company;

use App\Entity\Company;

final class CompanyResponse
{
    public function __construct(
        public int $id,
        public string $nit,
        public string $name,
        public ?string $address,
        public ?string $city,
        public ?string $phone,
        public ?string $email,
        public ?string $legalRepresentative,
        public ?string $practicesContactName,
        public ?int $studentCapacity,
        public ?string $sector,
        public string $status,
        public ?\DateTimeInterface $deletedAt,
    ) {
    }

    public static function fromEntity(Company $company): self
    {
        return new self(
            (int) $company->getId(),
            $company->getNit(),
            $company->getName(),
            $company->getAddress(),
            $company->getCity(),
            $company->getPhone(),
            $company->getEmail(),
            $company->getLegalRepresentative(),
            $company->getPracticesContactName(),
            $company->getStudentCapacity(),
            $company->getSector(),
            $company->getStatus(),
            $company->getDeletedAt(),
        );
    }
}