<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Concerns\SoftDeletable;
use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Usuario autenticable de la aplicación.
 *
 * Modelo mínimo necesario para que el firewall JWT resuelva al usuario
 * a partir del `email` (claim `username` del token) y valide su
 * contraseña hasheada. Las dos interfaces que implementa son contrato
 * con `symfony/security-core`:
 *
 *  - {@see UserInterface}: identificación y roles.
 *  - {@see PasswordAuthenticatedUserInterface}: obtención del hash
 *    de contraseña para que `UserPasswordHasherInterface` pueda
 *    compararlo.
 *
 * La tabla física se llama `users` (no `user`) porque algunos motores
 * SQL reservan ese nombre.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use SoftDeletable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 180)]
    private string $email = '';

    #[ORM\Column(type: 'string', length: 255)]
    private string $password = '';

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    /**
     * Identificador auto-generado por la base de datos.
     *
     * Es `null` mientras la entidad no haya sido persistida.
     */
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

    /**
     * Devuelve la contraseña hasheada almacenada en la base.
     *
     * Nunca devuelve el valor en claro; se guarda ya hasheado por
     * {@see \Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface::hashPassword()}.
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Roles efectivos del usuario.
     *
     * A los roles guardados en base se les añade `ROLE_USER` de forma
     * automática para garantizar el mínimo contractual que espera el
     * componente de seguridad. Se aplica `array_unique` para evitar
     * duplicados cuando el rol ya estaba persistido.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * Sustituye por completo los roles persistidos.
     *
     * No incluir `ROLE_USER` manualmente — lo añade {@see self::getRoles()}.
     *
     * @param list<string> $roles
     */
    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * Identificador único del usuario ante el sistema de seguridad.
     *
     * Símfony y Lexik JWT usan este valor como `username` del token.
     * Devolvemos el email porque es nuestra clave natural de login.
     */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * Hook del contrato {@see UserInterface} para limpiar datos
     * sensibles en memoria tras la autenticación.
     *
     * No guardamos la contraseña en claro nunca, así que no hay nada
     * que borrar. Se mantiene vacío para satisfacer la interfaz.
     */
    public function eraseCredentials(): void
    {
    }
}
