<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Concerns\SoftDeletable;
use App\Repository\AuthorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Autor del catálogo de libros.
 *
 * Participa en una relación muchos-a-muchos con {@see Book}. Aquí es
 * el **lado inverso** de la relación (`mappedBy: 'authors'`): Doctrine
 * no escribe cambios desde este lado al pivote; la sincronización se
 * delega al lado dueño, que es {@see Book}. Los helpers
 * {@see self::addBook()} y {@see self::removeBook()} mantienen ambos
 * extremos alineados para que el grafo en memoria sea coherente
 * independientemente de por dónde se haga la mutación.
 */
#[ORM\Entity(repositoryClass: AuthorRepository::class)]
#[ORM\Table(name: 'author')]
class Author
{
    use SoftDeletable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private string $firstName = '';

    #[ORM\Column(type: 'string', length: 100)]
    private string $lastName = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $biography = null;

    /** @var Collection<int, Book> */
    #[ORM\ManyToMany(targetEntity: Book::class, mappedBy: 'authors')]
    private Collection $books;

    /**
     * Inicializa la colección de libros como `ArrayCollection` vacía.
     *
     * Doctrine espera que las relaciones `to-many` siempre sean un
     * `Collection` no-nulo incluso antes de hidratar desde la base,
     * de lo contrario romperían las operaciones de `persist`.
     */
    public function __construct()
    {
        $this->books = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getBiography(): ?string
    {
        return $this->biography;
    }

    public function setBiography(?string $biography): self
    {
        $this->biography = $biography;

        return $this;
    }

    /**
     * Libros escritos por este autor.
     *
     * La colección se hidrata perezosamente la primera vez que se
     * accede. En endpoints de listado usa los repositorios con
     * `addSelect('a')` para pre-cargarla y evitar N+1.
     *
     * @return Collection<int, Book>
     */
    public function getBooks(): Collection
    {
        return $this->books;
    }

    /**
     * Asocia un libro a este autor y mantiene el otro lado en sincronía.
     *
     * Si la colección ya contiene el libro, no hace nada. En caso
     * contrario lo añade y llama a {@see Book::addAuthor()} para que
     * el lado dueño también refleje el cambio.
     */
    public function addBook(Book $book): self
    {
        if (!$this->books->contains($book)) {
            $this->books->add($book);
            $book->addAuthor($this);
        }

        return $this;
    }

    /**
     * Desasocia un libro de este autor y sincroniza el lado dueño.
     *
     * Si el libro no está en la colección, no hace nada. En caso
     * contrario lo elimina y llama a {@see Book::removeAuthor()}.
     */
    public function removeBook(Book $book): self
    {
        if ($this->books->removeElement($book)) {
            $book->removeAuthor($this);
        }

        return $this;
    }
}
