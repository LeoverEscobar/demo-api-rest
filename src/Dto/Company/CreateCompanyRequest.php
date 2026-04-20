<?php

declare(strict_types=1);

namespace App\Dto\Company;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateCompanyRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'El NIT es obligatorio')]
        #[Assert\Length(max: 20, maxMessage: 'El NIT no puede superar {{ limit }} caracteres')]
        public string $nit = '',

        #[Assert\NotBlank(message: 'El nombre es obligatorio')]
        #[Assert\Length(max: 200, maxMessage: 'El nombre no puede superar {{ limit }} caracteres')]
        public string $name = '',

        #[Assert\Length(max: 300, maxMessage: 'La dirección no puede superar {{ limit }} caracteres')]
        public ?string $address = null,

        #[Assert\Length(max: 100, maxMessage: 'La ciudad no puede superar {{ limit }} caracteres')]
        public ?string $city = null,

        #[Assert\Length(max: 30, maxMessage: 'El teléfono no puede superar {{ limit }} caracteres')]
        public ?string $phone = null,

        #[Assert\Email(message: 'El email debe ser válido')]
        #[Assert\Length(max: 150, maxMessage: 'El email no puede superar {{ limit }} caracteres')]
        public ?string $email = null,

        #[Assert\Length(max: 200, maxMessage: 'El representante legal no puede superar {{ limit }} caracteres')]
        public ?string $legalRepresentative = null,

        #[Assert\Length(max: 200, maxMessage: 'El contacto de prácticas no puede superar {{ limit }} caracteres')]
        public ?string $practicesContactName = null,

        #[Assert\Type(type: 'integer', message: 'La capacidad debe ser un número entero')]
        public ?int $studentCapacity = null,

        #[Assert\Length(max: 100, maxMessage: 'El sector no puede superar {{ limit }} caracteres')]
        public ?string $sector = null,

        #[Assert\Choice(choices: ['active', 'inactive'], message: 'El estado debe ser "active" o "inactive"')]
        public string $status = 'active',
    ) {
    }
}