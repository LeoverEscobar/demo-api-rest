<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Concerns\SoftDeletable;
use App\Repository\BookRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Libro del catálogo.
 *
 * Lado **dueño** (`owning side`) de la relación muchos-a-muchos con
 * {@see Author}. El lado dueño es el que Doctrine inspecciona para
 * escribir el pivote `book_author`: cualquier cambio en
 * `$this->authors` termina reflejándose en SQL. El lado inverso
 * ({@see Author::getBooks()}) se mantiene sincronizado por cortesía
 * para que el grafo en memoria sea consistente.
 *
 * Las `onDelete: 'CASCADE'` en las JoinColumns hacen que borrar un
 * libro elimine sus filas del pivote automáticamente a nivel de base
 * de datos, sin dependencia del ciclo de vida de Doctrine.
 */
#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Table(name: 'book')]
class Book
{
    use SoftDeletable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 200)]
    private string $title = '';

    #[ORM\Column(type: 'string', length: 20, unique: true, nullable: true)]
    private ?string $isbn = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $publicationYear = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $synopsis = null;

    /** @var Collection<int, Author> */
    #[ORM\ManyToMany(targetEntity: Author::class, inversedBy: 'books')]
    #[ORM\JoinTable(name: 'book_author')]
    #[ORM\JoinColumn(name: 'book_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'author_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $authors;

    public function __construct()
    {
        $this->authors = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(?string $isbn): self
    {
        $this->isbn = $isbn;

        return $this;
    }

    public function getPublicationYear(): ?int
    {
        return $this->publicationYear;
    }

    public function setPublicationYear(?int $publicationYear): self
    {
        $this->publicationYear = $publicationYear;

        return $this;
    }

    public function getSynopsis(): ?string
    {
        return $this->synopsis;
    }

    public function setSynopsis(?string $synopsis): self
    {
        $this->synopsis = $synopsis;

        return $this;
    }

    /**
     * Autores asociados al libro.
     *
     * @return Collection<int, Author>
     */
    public function getAuthors(): Collection
    {
        return $this->authors;
    }

    /**
     * Asocia un autor al libro.
     *
     * La sincronización del lado inverso ({@see Author::getBooks()})
     * no es estrictamente necesaria para el SQL — Doctrine lee solo
     * este lado dueño — pero ayuda a que el grafo en memoria sea
     * coherente si alguien itera `$author->getBooks()` tras
     * añadir un libro sin flush.
     */
    public function addAuthor(Author $author): self
    {
        if (!$this->authors->contains($author)) {
            $this->authors->add($author);
        }

        return $this;
    }

    public function removeAuthor(Author $author): self
    {
        $this->authors->removeElement($author);

        return $this;
    }

    /**
     * Vacía la colección de autores.
     *
     * Usado en {@see \App\Service\BookService::update()} para
     * implementar la semántica de reemplazo total: PUT reemplaza la
     * lista completa de autores en lugar de añadir/mergear.
     */
    public function clearAuthors(): self
    {
        $this->authors->clear();

        return $this;
    }
}
