<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Company\CompanyResponse;
use App\Dto\Company\CreateCompanyRequest;
use App\Dto\Company\UpdateCompanyRequest;
use App\Dto\Pagination\Page;
use App\Dto\Pagination\PageMeta;
use App\Dto\Pagination\PageQuery;
use App\Entity\Company;
use App\Enum\ApiError;
use App\Exception\ApiException;
use App\Repository\CompanyRepository;

final class CompanyService
{
    public function __construct(
        private readonly CompanyRepository $companies,
    ) {
    }

    public function paginate(PageQuery $query): Page
    {
        $slice = $this->companies->paginateOrdered($query->page, $query->size);
        $data = array_map(
            static fn (Company $c): CompanyResponse => CompanyResponse::fromEntity($c),
            $slice['items'],
        );

        return new Page(
            $data,
            PageMeta::build($query->page, $query->size, $slice['total']),
        );
    }

    public function get(int $id): CompanyResponse
    {
        return CompanyResponse::fromEntity($this->findOrFail($id));
    }

    public function create(CreateCompanyRequest $request): CompanyResponse
    {
        $existing = $this->companies->findOneByNit($request->nit);
        if ($existing && !$existing->isDeleted()) {
            throw new ApiException(
                ApiError::ValidationFailed,
                detail: "Ya existe una empresa con el NIT {$request->nit}",
                context: ['field' => 'nit', 'value' => $request->nit],
            );
        }

        $company = (new Company())
            ->setNit($request->nit)
            ->setName($request->name)
            ->setAddress($request->address)
            ->setCity($request->city)
            ->setPhone($request->phone)
            ->setEmail($request->email)
            ->setLegalRepresentative($request->legalRepresentative)
            ->setPracticesContactName($request->practicesContactName)
            ->setStudentCapacity($request->studentCapacity)
            ->setSector($request->sector)
            ->setStatus($request->status);

        $this->companies->save($company);

        return CompanyResponse::fromEntity($company);
    }

    public function update(int $id, UpdateCompanyRequest $request): CompanyResponse
    {
        $company = $this->findOrFail($id);

        if ($request->nit !== $company->getNit()) {
            $existing = $this->companies->findOneByNit($request->nit);
            if ($existing && !$existing->isDeleted() && $existing->getId() !== $id) {
                throw new ApiException(
                    ApiError::ValidationFailed,
                    detail: "Ya existe una empresa con el NIT {$request->nit}",
                    context: ['field' => 'nit', 'value' => $request->nit],
                );
            }
        }

        $company
            ->setNit($request->nit)
            ->setName($request->name)
            ->setAddress($request->address)
            ->setCity($request->city)
            ->setPhone($request->phone)
            ->setEmail($request->email)
            ->setLegalRepresentative($request->legalRepresentative)
            ->setPracticesContactName($request->practicesContactName)
            ->setStudentCapacity($request->studentCapacity)
            ->setSector($request->sector)
            ->setStatus($request->status);

        $this->companies->save($company);

        return CompanyResponse::fromEntity($company);
    }

    public function delete(int $id): void
    {
        $company = $this->findOrFail($id);
        $this->companies->softDelete($company);
    }

    private function findOrFail(int $id): Company
    {
        $company = $this->companies->find($id);
        if ($company === null) {
            throw new ApiException(
                ApiError::ResourceNotFound,
                detail: "La empresa con id $id no existe",
                context: ['entity' => 'company', 'id' => $id],
            );
        }

        return $company;
    }
}