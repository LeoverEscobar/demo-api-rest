# Demo API REST — Codebase de referencia para trainees

> Plantilla de API REST construida con **Symfony 8 + PHP 8.5 + MariaDB + Doctrine ORM**, pensada para que desarrolladores trainee entiendan cómo se organiza un backend moderno en capas.
>
> El objetivo no es "aprender Symfony" sino **aprender a pensar en capas**: una vez tengas claro cómo fluye un request desde el cliente hasta la base de datos y vuelve, vas a poder trabajar en casi cualquier backend, incluyendo Spring Boot, .NET Core o Express.

---

## 1. ¿Qué vas a encontrar aquí?

Una API que gestiona un catálogo de **libros** y **autores** (con relación muchos-a-muchos) protegida por autenticación **JWT**. Es pequeña a propósito: lo importante son los **patrones**, no la cantidad de features.

Lo que ya está implementado:

- Autenticación con JWT (login → token → uso del token en cada request)
- CRUD completo de libros y autores
- Paginación genérica
- Validación automática de payloads con mensajes de error en español
- Manejo centralizado de errores (una sola clase decide cómo se ve un error HTTP)
- Documentación Swagger UI generada automáticamente
- Seeder con datos de ejemplo
- Docker Compose para levantar MariaDB sin dolor

Lo que **no** está (y es intencional): tests automatizados, Docker del backend completo. Son temas de iteraciones posteriores.

---

## 2. Antes de empezar — qué necesitas instalado

| Herramienta | Versión mínima | Para qué |
|-------------|----------------|----------|
| **PHP** | 8.5 | El lenguaje del backend |
| **Composer** | 2.x | Gestor de dependencias de PHP (el equivalente a Maven/npm) |
| **Docker Desktop** | reciente | Para correr MariaDB sin instalarla en tu máquina |
| **Symfony CLI** | opcional | Levanta un servidor local con `symfony serve`. Si no la tienes, usa `php -S` |
| **Git** | cualquiera | Para clonar el repo |

### Cómo verificar que todo esté bien

Abre una terminal y corre estos comandos. Si alguno falla, instala esa herramienta antes de seguir.

```bash
php --version              # esperar 8.5.x
composer --version         # esperar 2.x
docker --version           # esperar Docker 20.x+
docker compose version     # esperar Compose v2.x
```

---

## 3. Levantar el ambiente paso a paso

### TL;DR — el flujo completo de un tirón

Si ya entiendes cada paso (o estás levantando una segunda máquina), corre esto y ya:

```bash
git clone <url-del-repo> demo-api-rest
cd demo-api-rest
composer install
docker compose up -d                                           # levanta MariaDB
# Espera ~20s a que el healthcheck esté "healthy" (docker compose ps)

# Genera llaves JWT (ver paso 4 para detalle; en Windows se hace con openssl CLI)
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096 -pass pass:$(grep JWT_PASSPHRASE .env | cut -d= -f2)
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout -passin pass:$(grep JWT_PASSPHRASE .env | cut -d= -f2)

php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed
symfony serve -d                                               # o: php -S 127.0.0.1:8000 -t public
```

Al terminar: http://localhost:8000/api/v1/doc (Swagger UI), credenciales **`admin@demo.test` / `admin123`**.

---

### La versión explicada paso a paso

Si es tu primera vez, sigue los pasos **en orden** y lee la explicación. Si algo falla, revisa la sección "Troubleshooting" al final.

### Paso 1 — Clonar e instalar dependencias

```bash
git clone <url-del-repo> demo-api-rest
cd demo-api-rest
composer install
```

`composer install` descarga todo lo que está en `composer.json` a la carpeta `vendor/` (que está gitignored). Esto puede tardar un par de minutos la primera vez.

### Paso 2 — Levantar la base de datos con Docker

```bash
docker compose up -d
```

Esto arranca un contenedor MariaDB 11 escuchando en el puerto `3306`. El `-d` significa "detached" — corre en segundo plano y te devuelve la terminal.

Verifica que esté corriendo y sano:

```bash
docker compose ps
```

Debería mostrar `demo_api_rest_mariadb` con estado `Up ... (healthy)`. Si dice `(health: starting)`, espera ~20 segundos y vuelve a ejecutar.

> **Nota**: el primer arranque descarga la imagen de MariaDB (~250 MB), así que puede tardar. Los siguientes son instantáneos.

### Paso 3 — Configurar variables de entorno locales

El archivo `.env` tiene valores por defecto. Si necesitas sobrescribirlos (por ejemplo, cambiar el puerto de la BD), copia `.env.local` (debería estar creado ya). Si no existe, créalo:

```bash
# .env.local (NO commitear)
DATABASE_URL="mysql://app:app@127.0.0.1:3306/demo_api_rest?serverVersion=11&charset=utf8mb4"
```

### Paso 4 — Generar las llaves JWT

El bundle JWT necesita un par de llaves RSA para firmar y verificar tokens. **Este paso es manual** porque el comando nativo `lexik:jwt:generate-keypair` falla en Windows por un bug conocido de la extensión OpenSSL de PHP.

**En Windows (con Git Bash o WSL)** — usa directamente el binario `openssl`:

```bash
mkdir -p config/jwt
# Copia el valor de JWT_PASSPHRASE del archivo .env y úsalo en los dos comandos:
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096 -pass pass:TU_PASSPHRASE
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout -passin pass:TU_PASSPHRASE
```

**En Linux/Mac**: puedes usar el comando nativo:

```bash
php bin/console lexik:jwt:generate-keypair
```

Las llaves quedan en `config/jwt/*.pem` y están gitignoreadas — nunca las commits. Si ya tienes las llaves generadas y corres `composer install` de nuevo, no las regenera (se respetan).

### Paso 5 — Crear la base de datos y correr migraciones

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
```

Esto crea la BD `demo_api_rest` y aplica la migración inicial, que crea las tablas `users`, `author`, `book`, `book_author` y `doctrine_migration_versions`.

### Paso 6 — Cargar datos de ejemplo (seed)

```bash
php bin/console app:seed
```

Crea:
- 1 usuario admin: **`admin@demo.test` / `admin123`**
- 3 autores
- 5 libros con relaciones muchos-a-muchos

### Paso 7 — Levantar el servidor

Si tienes la Symfony CLI:

```bash
symfony serve -d
```

Si no la tienes, usa el servidor built-in de PHP:

```bash
php -S 127.0.0.1:8000 -t public
```

El servidor escucha en **http://localhost:8000**.

### Paso 8 — Probar que todo funciona

Abre en tu navegador:

```
http://localhost:8000/api/v1/doc
```

Debería cargar Swagger UI con todos los endpoints listados. Ahí mismo puedes:

1. Hacer click en "Authorize" → pegar un token JWT
2. Probar cualquier endpoint sin tocar `curl` ni Postman

Para obtener un token, expande `POST /api/v1/auth/login` → Try it out → pega:

```json
{ "email": "admin@demo.test", "password": "admin123" }
```

Copia el `token` de la respuesta, vuelve a "Authorize" arriba y pégalo.

Listo — ahora puedes ejecutar cualquier endpoint protegido.

---

## 4. La arquitectura en capas

Este es el corazón del proyecto. **Entiende esto y entiendes todo el código**.

Cada request pasa por estas capas, en este orden:

```
Cliente HTTP
    │
    ▼
┌─────────────────┐
│   Controller    │  Recibe el HTTP. Valida el payload. Delega al Service.
└─────────────────┘
    │
    ▼
┌─────────────────┐
│    Service      │  Aplica reglas de negocio. Orquesta.
└─────────────────┘
    │
    ▼
┌─────────────────┐
│   Repository    │  Habla con la base de datos.
└─────────────────┘
    │
    ▼
┌─────────────────┐
│     Entity      │  El objeto persistido en la BD.
└─────────────────┘
```

En paralelo, tres tipos de objetos viajan entre capas:

- **DTO de entrada** (`CreateBookRequest`, `LoginRequest`): lo que llega del cliente.
- **DTO de salida** (`BookResponse`, `AuthorResponse`): lo que se devuelve al cliente.
- **Entity** (`Book`, `Author`, `User`): el objeto que Doctrine carga/guarda.

### Analogía con Spring Boot

Si vienes de Spring, el mapeo es casi uno a uno:

| Symfony | Spring Boot |
|---------|-------------|
| Controller | `@RestController` |
| Service | `@Service` |
| Repository (extends `ServiceEntityRepository`) | `@Repository` que extiende `JpaRepository` |
| Entity con atributos `#[ORM\...]` | `@Entity` con `@Column`, `@Table` |
| DTO con `#[Assert\...]` | DTO con `@NotBlank`, `@Size` (Bean Validation) |
| `#[MapRequestPayload]` | `@RequestBody @Valid` |
| `ApiExceptionListener` | `@ControllerAdvice` + `@ExceptionHandler` |

La filosofía es la misma: **separar responsabilidades para que cada clase tenga una razón para cambiar**.

---

## 5. Cómo fluye un request — ejemplo completo

Sigamos paso a paso qué pasa cuando el cliente hace:

```
POST /api/v1/books
Authorization: Bearer eyJ...
Content-Type: application/json

{ "title": "La Odisea", "authorIds": [1, 2] }
```

### Paso 1 — El firewall valida el JWT

`config/packages/security.yaml` define que `/api/v1/*` requiere JWT. Antes de que tu código se ejecute, el firewall verifica la firma del token y carga al usuario de la BD.

- Si no hay token → el `JwtAuthenticationFailureSubscriber` lanza `ApiException(AuthenticationRequired)`.
- Si el token es inválido o expirado → también se traduce a excepción de dominio.
- Si todo bien → el usuario queda disponible en `$this->getUser()`.

### Paso 2 — El router encuentra el controller

Gracias al atributo `#[Route('/api/v1/books', methods: ['POST'])]` en `BookController::create`, Symfony sabe que este request va ahí.

### Paso 3 — El payload se valida automáticamente

La firma del método es:

```php
public function create(#[MapRequestPayload] CreateBookRequest $request): JsonResponse
```

El atributo `#[MapRequestPayload]` hace tres cosas **antes** de que el cuerpo del método se ejecute:

1. Lee el body JSON y lo deserializa a un objeto `CreateBookRequest`.
2. Corre el componente de validación con los `#[Assert\...]` que declara ese DTO.
3. Si algo falla, lanza una excepción que el listener global traduce a `422 validation_failed`.

Si el payload llega al método, es porque ya pasó la validación. **Esto es enorme**: el cuerpo del controller queda limpio, sin `if` para chequear campos.

### Paso 4 — El controller delega al Service

```php
return new JsonResponse($this->books->create($request), Response::HTTP_CREATED);
```

**El controller no hace lógica de negocio**. Su única responsabilidad es:

- Recibir el request
- Delegar al service
- Devolver el status correcto

Nunca agregues reglas de negocio en un controller. Siempre al service.

### Paso 5 — El Service aplica las reglas

`BookService::create`:

```php
public function create(CreateBookRequest $request): BookResponse
{
    $authors = $this->resolveAuthors($request->authorIds);  // <- regla de negocio

    $book = (new Book())
        ->setTitle($request->title)
        ->setIsbn($request->isbn)
        ->setPublicationYear($request->publicationYear)
        ->setSynopsis($request->synopsis);

    foreach ($authors as $author) {
        $book->addAuthor($author);
    }

    $this->em->persist($book);
    $this->em->flush();

    return BookResponse::fromEntity($book);
}
```

La regla de negocio relevante es: **"un libro debe tener al menos un autor existente"**. Si el cliente envía un ID que no existe, `resolveAuthors()` lanza `ApiException(ValidationFailed, context: ['missingAuthorIds' => [99]])`.

### Paso 6 — El Repository guarda en BD

Doctrine ejecuta los `INSERT` correspondientes: uno en `book`, y uno en `book_author` por cada autor asociado.

### Paso 7 — Se devuelve un DTO de salida

`BookResponse::fromEntity($book)` convierte la entidad Doctrine en un objeto plano con solo los campos que queremos exponer.

**Nunca devuelvas la entidad directamente**: pasarías al cliente campos internos y provocarías lazy-loading accidental al serializar.

### Paso 8 — El cliente recibe JSON

```json
{
  "id": 6,
  "title": "La Odisea",
  "isbn": null,
  "publicationYear": null,
  "synopsis": null,
  "authors": [
    { "id": 1, "firstName": "Gabriel", "lastName": "García Márquez", "biography": "..." },
    { "id": 2, "firstName": "Jorge Luis", "lastName": "Borges", "biography": "..." }
  ]
}
```

---

## 6. Manejo de errores — el patrón que más vas a usar

**Regla dorada**: si algo falla y quieres comunicárselo al cliente, **lanza una `ApiException`**. Nunca construyas una respuesta de error a mano.

### Los actores

1. **`ApiError` (enum)**: catálogo cerrado de errores posibles. Cada caso tiene status HTTP y título en español.
2. **`ApiException`**: la única excepción de dominio. Recibe un `ApiError` + detalle + contexto.
3. **`ApiExceptionListener`**: el único lugar que construye la respuesta JSON. Captura toda excepción bajo `/api/*` y la traduce a formato RFC 7807 (`application/problem+json`).

### Cómo se ve una respuesta de error

```json
{
  "type": "about:blank",
  "code": "resource_not_found",
  "title": "Recurso no encontrado",
  "status": 404,
  "detail": "El libro con id 999 no existe",
  "context": { "entity": "book", "id": 999 }
}
```

El cliente puede leer `code` (identificador técnico estable) para decidir cómo manejar el error, y mostrar `title` o `detail` al usuario final.

### Cómo lanzar errores desde tu código

```php
// Recurso no encontrado
throw new ApiException(
    ApiError::ResourceNotFound,
    detail: "El libro con id $id no existe",
    context: ['entity' => 'book', 'id' => $id],
);

// Regla de negocio violada
throw new ApiException(
    ApiError::BusinessRuleViolation,
    detail: 'No puedes borrar un libro con préstamos activos',
    context: ['activeLoans' => 3],
);

// Error de validación semántico (más allá de los Assert)
throw new ApiException(
    ApiError::ValidationFailed,
    detail: 'El ISBN ya está registrado',
    context: ['field' => 'isbn', 'value' => $request->isbn],
);
```

### Qué **NO** hacer

```php
// MAL: construir la respuesta a mano
return new JsonResponse(['error' => 'not found'], 404);

// MAL: crear una subclase de ApiException
class BookNotFoundException extends ApiException { ... }

// MAL: lanzar excepciones genéricas y dejar que exploten
throw new \RuntimeException('Something went wrong');
```

Si necesitas un caso de error que no existe en `ApiError`, **agrégalo al enum** (con su status y título). No crees jerarquías de excepciones.

---

## 6b. Soft delete — cómo funciona

**Ningún `DELETE` de la API borra físicamente una fila**. En su lugar, marca la columna `deleted_at` con el timestamp actual. La fila sigue en la tabla, pero deja de aparecer en queries gracias a un filtro global de Doctrine.

### Las piezas

1. **`src/Entity/Concerns/SoftDeletable.php`** — trait reutilizable que añade la columna `deleted_at` y los métodos `markAsDeleted()`, `restore()`, `isDeleted()`, `getDeletedAt()`.
2. **`src/Doctrine/SoftDeletableFilter.php`** — filtro SQL que inyecta `WHERE deleted_at IS NULL` en toda query que toque una entidad con el trait, incluidos JOINs.
3. **`config/packages/doctrine.yaml`** — registra el filtro como `enabled: true` por defecto.
4. **`src/Repository/*Repository.php`** — cada repo expone `softDelete($entity)` que encapsula `markAsDeleted()` + `save()`.
5. **Los services** — en `delete(int $id)` llaman a `$repo->softDelete($entity)` en lugar de `remove($entity)`.

### Consecuencias prácticas

- `GET /api/v1/books/1` tras soft-delete → `404 resource_not_found`. Para la API, ese libro dejó de existir.
- `SELECT * FROM book WHERE id = 1` directo en la BD → **aún existe**, con `deleted_at` populado. El histórico queda para auditoría.
- Si un autor es borrado y estaba asociado a un libro vivo → el libro sigue existiendo pero ese autor desaparece de su colección `authors[]`.
- Crear un libro referenciando un autor soft-deleted → `422 validation_failed` con `context.missingAuthorIds`: el filtro hace que "no exista" desde la perspectiva de la query.

### Cómo aplicar soft delete a una nueva entidad

Solo añade el trait:

```php
use App\Entity\Concerns\SoftDeletable;

#[ORM\Entity(repositoryClass: PublisherRepository::class)]
class Publisher
{
    use SoftDeletable;
    // ... resto de la entidad
}
```

El filtro se activa solo — detecta el campo `deletedAt` por reflexión.

En el repositorio, añade los mismos `save()`, `remove()`, `softDelete()` siguiendo el patrón de `BookRepository`.

### Cuándo desactivar el filtro

Muy pocas veces. Un ejemplo válido: un comando de administración que lista "todo incluyendo borrados". Para desactivarlo puntualmente:

```php
$this->em->getFilters()->disable('soft_deletable');
// ... query que incluye borrados
$this->em->getFilters()->enable('soft_deletable');
```

### Trampas que tienes que conocer

- **Las queries crudas no aplican el filtro**. `php bin/console dbal:run-sql "SELECT * FROM book"` devuelve también los borrados. El filtro solo se ejecuta cuando las queries pasan por el ORM.
- **Los constraints `UNIQUE` no saben de `deleted_at`**. Si un usuario con email `a@b.c` es soft-deleted, **no puedes crear otro** con el mismo email: la UNIQUE sigue ahí. Si necesitas "reciclar" valores únicos, hay que restaurar el registro (`$entity->restore()` + `$repo->save()`).
- **No hay hard delete desde el código**. Los repos no exponen un método `remove()`; la única forma de borrar físicamente es con una query DDL directa (`dbal:run-sql "DELETE FROM ..."`). Esto es intencional: obliga a que el borrado físico sea siempre una decisión deliberada y auditable, nunca accidental.

---

## 6c. CORS — cómo está configurado

El backend permite que un frontend en otro origen (por ejemplo un Vue sirviéndose en `http://localhost:5173` con Vite) lo consuma sin que el navegador bloquee los requests. Esto es lo que hace posible que un `fetch()` cross-origin funcione.

### Piezas

1. **`nelmio/cors-bundle`** instalado en `composer.json`.
2. **`config/packages/nelmio_cors.yaml`** define qué orígenes, métodos y headers se permiten:
   ```yaml
   nelmio_cors:
       defaults:
           origin_regex: true
           allow_origin: ['%env(CORS_ALLOW_ORIGIN)%']
           allow_methods: ['GET', 'OPTIONS', 'POST', 'PUT', 'PATCH', 'DELETE']
           allow_headers: ['Content-Type', 'Authorization']
           expose_headers: ['Link']
           max_age: 3600
       paths:
           '^/api/': null
   ```
3. **`.env`** tiene `CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'`. Es un regex que acepta cualquier puerto de `localhost` o `127.0.0.1` en `http` o `https`. Perfecto para desarrollo.

### Cómo funciona (para los curiosos)

Cuando el Vue hace `fetch('http://localhost:8000/api/v1/books', { headers: { Authorization: 'Bearer ...' }})`, el navegador primero manda un `OPTIONS /api/v1/books` (llamado **preflight**) preguntando "¿me dejas hacer GET con header Authorization desde este origen?". El bundle responde con los headers `Access-Control-Allow-*`. Si todo cuadra, el navegador ejecuta el `GET` real.

Sin CORS configurado, el `OPTIONS` fallaría con `405 Method Not Allowed` y el navegador bloquearía el `GET` silenciosamente — el fetch quedaría "pegado" hasta timeout.

### Cambiar el origen permitido

Si tu front corre en un dominio que no sea localhost, edita `.env.local` (no el `.env` committeado):

```bash
# ejemplo: permitir solo el dominio de tu staging
CORS_ALLOW_ORIGIN='^https://app\.staging\.miempresa\.com$'
```

El valor es un **regex**. Tenés que escapar los puntos con `\.` y anclar con `^$` para evitar coincidencias parciales.

### Por qué no usamos un proxy de Vite

El proxy de Vite es una alternativa válida, pero deja el código del front acoplado al puerto de desarrollo. Con CORS configurado en el backend, la URL del backend está explícita en el código del front (`fetch('http://localhost:8000/...')`), lo cual es más claro y lo mismo que pasará en producción.

---

## 6d. `ContentLengthListener` — por qué existe un listener raro

En `src/EventListener/ContentLengthListener.php` hay un listener que solo hace una cosa: **añadir el header `Content-Length` a toda respuesta bajo `/api/*`**. Parece tonto. No lo es.

### El problema que resuelve

El servidor built-in de PHP (`php -S`) — el que usamos en desarrollo — **omite el header `Content-Length`** al responder. En su lugar, manda `Connection: close` y confía en que el cierre de la conexión TCP marcará el fin del body.

Con `curl` directo al backend, eso funciona. Pero cuando hay un proxy en el medio (típicamente el dev server de Vite con su `server.proxy`), la cosa se rompe:

1. Browser → Vite: conexión keep-alive (reutilizable)
2. Vite → backend: conexión nueva, lee hasta EOF
3. Backend cierra la conexión (fin del body en su perspectiva)
4. Vite reenvía bytes al browser en la conexión keep-alive
5. Vite no sabe decirle al browser "ya no hay más bytes" porque no calculó `Content-Length` (ni viene `Transfer-Encoding: chunked`)
6. **El browser espera más bytes hasta el timeout**. Las tablas del front "se quedan pegadas".

### La solución

El listener calcula `strlen($response->getContent())` y setea el header antes de emitir. El proxy ahora sabe exactamente cuántos bytes reenviar, y el browser cierra el body cuando llega al byte anunciado.

### Detalles de implementación

- **Solo actúa bajo `/api/*`** — no interfiere con Swagger UI, assets estáticos o perfiler.
- **Respeta respuestas que ya tienen el header** (p.ej. streaming).
- **Se salta `BinaryFileResponse` y `StreamedResponse`** porque en esos casos el tamaño real no se conoce de antemano.
- **Prioridad `-1024`** para correr después de los demás listeners (CORS, compresión, etc.).

### ¿Lo vas a necesitar en producción?

No. Nginx + PHP-FPM, Apache, Caddy, todos setean `Content-Length` automáticamente. Pero dejar el listener no hace daño: si ya hay header, no lo reemplaza.

---

## 7. Cómo agregar un recurso nuevo — receta paso a paso

Supongamos que quieres agregar un recurso `Publisher` (editorial). Sigue estos pasos replicando exactamente el patrón de `Author`:

### 1. Crear la entidad

`src/Entity/Publisher.php`:

```php
#[ORM\Entity(repositoryClass: PublisherRepository::class)]
#[ORM\Table(name: 'publisher')]
class Publisher
{
    #[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    // getters y setters fluidos (setName(): self ...)
}
```

### 2. Crear el repositorio

`src/Repository/PublisherRepository.php` extiende `ServiceEntityRepository<Publisher>`. Añade los métodos de consulta que necesites (ej. `paginateByName`).

### 3. Crear los DTOs

- `src/Dto/Publisher/CreatePublisherRequest.php` con `#[Assert\...]`
- `src/Dto/Publisher/UpdatePublisherRequest.php`
- `src/Dto/Publisher/PublisherResponse.php` con factory `fromEntity()`

### 4. Crear el servicio

`src/Service/PublisherService.php` con `paginate`, `get`, `create`, `update`, `delete`. Usa `ApiException` para errores. Usa `$this->publishers->save($entity)` / `$this->publishers->softDelete($entity)` en lugar del `EntityManager`. Copia el patrón de `AuthorService` tal cual.

### 5. Crear el controller

`src/Controller/PublisherController.php` con `#[Route('/api/v1/publishers')]`. Copia el patrón de `AuthorController` método por método.

### 6. Generar la migración y aplicarla

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate --no-interaction
```

### 7. Regenerar la documentación OpenAPI

```bash
php bin/console nelmio:apidoc:dump --format=json > docs/openapi.json
```

### 8. Listo

Abre `http://localhost:8000/api/v1/doc` y verifica que el nuevo recurso aparece documentado.

**Tiempo esperado para un trainee**: 1 a 2 horas la primera vez, 20-30 minutos después de repetir el patrón un par de veces.

---

## 8. Convenciones de código

### Política bilingüe (obligatoria)

| Qué | Idioma |
|-----|--------|
| Nombres de clases, métodos, variables, enums, tablas, columnas | **Inglés** |
| Rutas URL y archivos | **Inglés** |
| Mensajes de validación (`message:` en los `Assert`) | **Español** |
| Títulos del enum `ApiError` | **Español** |
| Descripciones OpenAPI (`summary:`, `description:`) | **Español** |
| Comentarios y PHPDoc descriptivo | **Español** |
| Anotaciones técnicas `@param`, `@return`, `@throws` | **Inglés** |

Regla rápida: **si lo lee un humano final (usuario o trainee), va en español; si lo consume el compilador o el IDE, va en inglés**.

### Nombres

- **Entidades**: singular, PascalCase (`Book`, no `Books`)
- **Tablas**: singular, snake_case (`book`, `book_author`)
- **Services**: `<Recurso>Service` (`BookService`)
- **Controllers**: `<Recurso>Controller` (`BookController`)
- **DTOs de entrada**: `<Acción><Recurso>Request` (`CreateBookRequest`)
- **DTOs de salida**: `<Recurso>Response` (`BookResponse`)
- **Excepciones**: siempre `ApiException` — ver sección 6

### Inmutabilidad

- Services: `final` + dependencias `private readonly`
- DTOs: `final`, propiedades públicas
- Controllers: `final`
- Entidades: **no** final (Doctrine genera proxies que necesitan herencia)

### Sin abstracciones prematuras

**No crees `BaseController`, `AbstractService` ni `CrudController`**. Es mejor que Book y Author se repitan claramente a que haya una clase base mágica que los trainees tengan que entender antes de escribir su primer recurso. La repetición es pedagógica.

### Sin comentarios redundantes

```php
// MAL: el comentario repite la firma
/**
 * @param int $id
 * @return BookResponse
 */
public function get(int $id): BookResponse { ... }

// BIEN: solo documenta lo que la firma no expresa
/**
 * @throws ApiException si el libro no existe.
 */
public function get(int $id): BookResponse { ... }
```

---

## 9. Probar la API

### Desde Swagger UI (recomendado)

- http://localhost:8000/api/v1/doc
- Click en "Authorize", pega un token obtenido de `/api/v1/auth/login`, cierra el diálogo
- Expande cualquier endpoint, "Try it out", ajusta el payload, "Execute"

### Desde curl

```bash
# 1. Login y guardar el token en una variable
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@demo.test","password":"admin123"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN),true)["token"];')

# 2. Listar libros
curl http://localhost:8000/api/v1/books -H "Authorization: Bearer $TOKEN"

# 3. Crear un autor
curl -X POST http://localhost:8000/api/v1/authors \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"firstName":"Isabel","lastName":"Allende"}'

# 4. Crear un libro enlazando autor
curl -X POST http://localhost:8000/api/v1/books \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"title":"La casa de los espiritus","authorIds":[4]}'
```

### Desde Postman / Insomnia / Bruno

Importa el archivo `docs/openapi.json` — estas herramientas lo leen directamente y generan una colección completa.

---

## 10. Comandos útiles

```bash
# Limpiar cache (después de cambiar configs)
php bin/console cache:clear

# Ver todas las rutas de la aplicación
php bin/console debug:router

# Inspeccionar el contenedor de servicios
php bin/console debug:container

# Validar que el mapping de Doctrine sea correcto
php bin/console doctrine:schema:validate

# Generar una nueva migración cuando modificas entidades
php bin/console doctrine:migrations:diff

# Aplicar migraciones pendientes
php bin/console doctrine:migrations:migrate

# Ejecutar una query ad-hoc en la BD
php bin/console dbal:run-sql "SELECT * FROM book"

# Ver los comandos de la app
php bin/console list app

# Re-generar la doc OpenAPI después de tocar controllers/DTOs
php bin/console nelmio:apidoc:dump --format=json > docs/openapi.json

# Apagar el contenedor MariaDB (conserva los datos)
docker compose down

# Apagar y borrar los datos (empezar de cero)
docker compose down -v
```

---

## 11. Troubleshooting

### `docker compose up -d` falla con "cannot connect to Docker daemon"

Docker Desktop no está corriendo. Ábrelo desde el menú de inicio y espera a que diga "Docker Desktop is running". Vuelve a intentar.

### `php bin/console doctrine:database:create` falla con "connection refused"

La BD no está lista. Verifica con `docker compose ps` que el contenedor esté `(healthy)`. Si dice `(health: starting)`, espera 20 segundos.

### `lexik:jwt:generate-keypair` falla en Windows

Usa el fallback manual con OpenSSL descrito en el Paso 4. Es un bug conocido de la extensión OpenSSL de PHP en Windows.

### `doctrine:schema:validate` dice "Schema is not in sync"

En MariaDB esto suele ser un falso positivo por cómo el motor renderiza los tipos `JSON` y constraints `UNIQUE nullable`. Mientras la migración haya corrido sin errores y los endpoints funcionen, ignóralo.

### Cambié una entidad y Doctrine no detecta el cambio

Limpia el cache: `php bin/console cache:clear`.

### Los endpoints devuelven `Content-Type: application/problem+json` con `title` raro

Buena señal — es el listener global convirtiendo una excepción a la respuesta estándar. Lee el campo `detail` y `context` para entender qué falló.

### El token funciona en curl pero no en el navegador

CORS está configurado vía `nelmio/cors-bundle`. Por defecto acepta cualquier origen `http://localhost:*` y `http://127.0.0.1:*` (ver `CORS_ALLOW_ORIGIN` en `.env`). Si tu front corre en otro dominio, actualiza ese regex en el `.env` o en `.env.local`.

### Las peticiones del front (Vue, React, etc.) se quedan "pegadas" hasta el timeout del navegador

Dos causas posibles, ambas ya resueltas en este repo — si vuelven a aparecer es porque algo se desactivó:

1. **Preflight CORS** bloqueado: el navegador recibe un `405 Method Not Allowed` al `OPTIONS` antes del request real. Verifica que `config/packages/nelmio_cors.yaml` existe y que el origen de tu front coincide con `CORS_ALLOW_ORIGIN` del `.env`. Detalle completo en la sección 6c.
2. **Sin `Content-Length`**: `php -S` por defecto omite el header y responde `Connection: close`. Si hay un proxy (Vite) en medio, el browser nunca sabe cuándo termina el body. El listener en `src/EventListener/ContentLengthListener.php` lo arregla automáticamente. Detalle completo en la sección 6d.

Diagnóstico rápido desde terminal:

```bash
# ¿Preflight OK?
curl -i -X OPTIONS http://localhost:8000/api/v1/books \
  -H 'Origin: http://localhost:5173' \
  -H 'Access-Control-Request-Method: GET' \
  -H 'Access-Control-Request-Headers: Authorization'
# Debe devolver 200 + headers Access-Control-Allow-*

# ¿Viene Content-Length?
curl -i http://localhost:8000/api/v1/doc.json
# Debe incluir "Content-Length: <numero>" en los headers
```

### "No hay carpeta `vendor/`"

Ejecuta `composer install`.

### Me quedé sin datos o la BD quedó rara

```bash
php bin/console doctrine:schema:drop --force --full-database
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed
```

Esto vuelve a dejar la BD limpia con los datos del seed.

---

## 12. Qué leer primero si quieres entender el código

En este orden:

1. **`src/Entity/Book.php`** — una entidad simple con relación M:N. Los comentarios explican owning vs inverse side.
2. **`src/Dto/Book/CreateBookRequest.php`** — un DTO de entrada con validaciones.
3. **`src/Controller/BookController.php`** — ve cómo cada método es de 1-2 líneas.
4. **`src/Service/BookService.php`** — aquí están las reglas de negocio. Lee `resolveAuthors()` para ver cómo se lanzan `ApiException`.
5. **`src/EventListener/ApiExceptionListener.php`** — el único lugar que convierte excepciones a JSON. Las 4 ramas son todas las formas de fallar de la API.
6. **`src/EventSubscriber/JwtAuthenticationFailureSubscriber.php`** — cómo un bundle externo (Lexik) se integra con nuestro patrón de errores propio (principio *single source of truth*).

No intentes leer todo de corrido. Ve recurso por recurso: Book completo, luego Author completo, luego User/Auth.

---

## 13. Recursos externos recomendados

- [Documentación oficial Symfony](https://symfony.com/doc/current/index.html)
- [The Twelve-Factor App](https://12factor.net/) — filosofía de cómo configurar apps
- [RFC 7807 — Problem Details for HTTP APIs](https://datatracker.ietf.org/doc/html/rfc7807) — el estándar que seguimos para errores
- [Doctrine ORM: Association Mapping](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/association-mapping.html) — para entender owning vs inverse side

---

## 14. ¿Preguntas?

Antes de preguntar, revisa:

1. Este README
2. Los comentarios del código de la clase que estás tocando
3. `docs/openapi.json` o Swagger UI para el contrato exacto
4. El archivo `CLAUDE.md` (contiene la misma info resumida)

Si sigues con la duda, pregúntale al team lead o levanta un ticket. **No hay preguntas tontas** — prefiero explicarte dos veces el patrón a que gastes un día dando vueltas.
