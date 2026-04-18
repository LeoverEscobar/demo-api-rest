<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\User;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Siembra datos de ejemplo en la base.
 *
 * Se invoca con `php bin/console app:seed`. No es idempotente:
 * ejecutarlo dos veces sobre la misma BD duplica los datos (o falla
 * por la UNIQUE de `users.email` / `book.isbn`). El flujo normal
 * para "resetear" es:
 *
 * ```
 * php bin/console doctrine:schema:drop --force --full-database
 * php bin/console doctrine:migrations:migrate --no-interaction
 * php bin/console app:seed
 * ```
 *
 * Crea:
 *   - 1 usuario admin (`admin@demo.test` / `admin123`).
 *   - 3 autores hispanoamericanos.
 *   - 5 libros con relaciones muchos-a-muchos que suman 8 filas en
 *     el pivote `book_author` (verificable como canario del M:N).
 */
#[AsCommand(
    name: 'app:seed',
    description: 'Crea datos de ejemplo: 1 admin, 3 autores, 5 libros con relaciones M:N',
)]
final class SeedCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthorRepository $authors,
        private readonly BookRepository $books,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $admin = (new User())
            ->setEmail('admin@demo.test')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $this->users->save($admin);

        $garciaMarquez = (new Author())
            ->setFirstName('Gabriel')
            ->setLastName('García Márquez')
            ->setBiography('Novelista colombiano, premio Nobel de Literatura en 1982.');
        $borges = (new Author())
            ->setFirstName('Jorge Luis')
            ->setLastName('Borges')
            ->setBiography('Escritor argentino, referente de la literatura universal del siglo XX.');
        $cortazar = (new Author())
            ->setFirstName('Julio')
            ->setLastName('Cortázar')
            ->setBiography('Escritor argentino, maestro del cuento y la novela experimental.');

        foreach ([$garciaMarquez, $borges, $cortazar] as $author) {
            $this->authors->save($author);
        }

        /** @var list<array{title: string, isbn: ?string, year: int, authors: list<Author>}> $books */
        $books = [
            [
                'title' => 'Cien años de soledad',
                'isbn' => '978-0307474728',
                'year' => 1967,
                'authors' => [$garciaMarquez],
            ],
            [
                'title' => 'El Aleph',
                'isbn' => '978-8499890944',
                'year' => 1949,
                'authors' => [$borges],
            ],
            [
                'title' => 'Rayuela',
                'isbn' => '978-8437604572',
                'year' => 1963,
                'authors' => [$cortazar],
            ],
            [
                'title' => 'Seis problemas para Don Isidro Parodi',
                'isbn' => null,
                'year' => 1942,
                'authors' => [$borges, $cortazar],
            ],
            [
                'title' => 'Antología conjunta',
                'isbn' => null,
                'year' => 1985,
                'authors' => [$garciaMarquez, $borges, $cortazar],
            ],
        ];

        foreach ($books as $data) {
            $book = (new Book())
                ->setTitle($data['title'])
                ->setIsbn($data['isbn'])
                ->setPublicationYear($data['year']);
            foreach ($data['authors'] as $author) {
                $book->addAuthor($author);
            }
            $this->books->save($book);
        }

        $io->success('Seed listo: 1 admin, 3 autores, 5 libros.');
        $io->writeln('Credenciales admin: <info>admin@demo.test / admin123</info>');

        return Command::SUCCESS;
    }
}
