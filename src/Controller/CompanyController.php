<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Company\CreateCompanyRequest;
use App\Dto\Company\UpdateCompanyRequest;
use App\Dto\Pagination\PageQuery;
use App\Service\CompanyService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/companies', name: 'api_companies_')]
final class CompanyController
{
    public function __construct(private readonly CompanyService $companies) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(#[MapQueryString] PageQuery $query): JsonResponse
    {
        return new JsonResponse($this->companies->paginate($query));
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        return new JsonResponse($this->companies->get($id));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateCompanyRequest $request): JsonResponse
    {
        $response = $this->companies->create($request);
        return new JsonResponse($response, Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(int $id, #[MapRequestPayload] UpdateCompanyRequest $request): JsonResponse
    {
        $response = $this->companies->update($id, $request);
        return new JsonResponse($response);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->companies->delete($id);
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

