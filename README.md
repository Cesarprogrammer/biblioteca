# Biblioteca

Gestión de biblioteca: libros, autores, categorías, socios y préstamos.

- **Backend:** Laravel 12 + Sanctum (login por cookie de sesión) + SQL Server
- **Frontend:** Vue 3 (SPA) + Vuetify 3 + Vue Router + Pinia, compilado con Vite

## Requisitos

- PHP 8.2 con las extensiones `pdo_sqlsrv` y `sqlsrv`
- Composer, Node 20
- SQL Server (por defecto `localhost:1433`, autenticación de Windows)

## Instalación

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Crear la base de datos `biblioteca` en SQL Server y ajustar el `.env`:

```
DB_CONNECTION=sqlsrv
DB_HOST=localhost
DB_PORT=1433
DB_DATABASE=biblioteca
DB_USERNAME=        # vacío = autenticación de Windows
DB_PASSWORD=
DB_TRUST_SERVER_CERTIFICATE=true
```

Luego:

```bash
php artisan migrate --seed
```

## Ejecutar

En dos terminales:

```bash
php artisan serve   # http://localhost:8000
npm run dev         # Vite con recarga en caliente
```

O `npm run build` una vez y solo `php artisan serve`.

### Usuarios de prueba

| Correo | Contraseña | Rol |
|---|---|---|
| admin@biblioteca.com | password | Administrador (gestiona usuarios) |
| bibliotecario@biblioteca.com | password | Bibliotecario |

## Reglas de negocio

- Un préstamo descuenta un ejemplar disponible; la devolución lo repone.
- Un socio no puede pedir prestado si está inactivo, tiene préstamos vencidos o ya tiene 3 activos.
- El total de ejemplares de un libro no puede bajar de los que están prestados.
- No se pueden eliminar autores, categorías, libros o socios con registros asociados.

## Estructura

```
app/Http/Controllers/Api/      Controladores de la API REST
app/Http/Controllers/Concerns/ Búsqueda/orden/paginación común
app/Models/                    Autor, Categoria, Libro, Socio, Prestamo, User
routes/api.php                 Rutas /api/* (protegidas con auth:sanctum)
resources/js/
  api/http.js                  Axios configurado para Sanctum
  stores/                      Pinia: auth, notificaciones
  router/                      Rutas y guardas (login, solo admin)
  components/CrudPage.vue      Tabla paginada en servidor + formulario reutilizable
  views/                       Pantallas de cada módulo
```

## Portal del socio, reservas y avisos

- **Mi cuenta** (`/acceso` → `/mi-cuenta`): el socio entra con su documento o correo y contraseña.
  Ve sus préstamos con cuenta atrás, los renueva (máx. 2 veces si nadie lo espera), gestiona reservas,
  consulta su historial y cambia su contraseña. Demo: `12345678` / `password`.
- La contraseña del socio la asigna el personal en **Panel → Socios** (campo «Contraseña para la web»).
- **Lista de espera**: en la ficha de un libro agotado, «Avísame cuando vuelva». Al devolverse un ejemplar
  se aparta 48 h para el primero de la cola y se le avisa por correo. Si no lo recoge, pasa al siguiente.
  El personal lo gestiona en **Panel → Reservas**.
- **Avisos por correo**: recordatorio 2 días antes del vencimiento, aviso de retraso y reserva lista.
  Se envían con `php artisan biblioteca:avisos`, programado cada hora. Para que corra solo:
  `php artisan schedule:work` (desarrollo) o un cron con `php artisan schedule:run` (producción).
  Con `MAIL_MAILER=log` los correos se escriben en `storage/logs/laravel.log`; configure SMTP para enviarlos de verdad.
- **Alta por ISBN**: en «Nuevo libro», escriba o escanee el ISBN y se rellenan título, autor, editorial,
  sinopsis y portada desde Open Library. Si PHP da «cURL error 60» en Windows, defina `HTTP_CA_BUNDLE`
  en `.env` con la ruta a un bundle de certificados (o configure `curl.cainfo` en `php.ini`).
- Reglas configurables en `config/biblioteca.php` (días de préstamo, renovaciones, reservas, horas de recogida).

## Librería en línea «Entre Páginas»

El proyecto pasó de biblioteca de préstamos a **librería en línea**. Demo: `ana.garcia@example.com` / `password` (cliente) y `admin@biblioteca.com` / `password` (panel).

- **Tienda**: precios, ofertas, stock, carrito (se guarda en el navegador), caja con envío gratis desde $599 y pago con tarjeta *simulado* o contra entrega. Los precios siempre los recalcula el servidor.
- **Libro del día**: un libro distinto cada día con 25 % de descuento y cuenta atrás.
- **¿Qué leo hoy?**: recomendaciones según el estado de ánimo.
- **Juego «Primeras líneas»**: adivinar el libro por su primera frase (campo `primera_frase` del libro; la respuesta viaja cifrada).
- **Club de lectores**: puntos por comprar, reseñar, jugar y registrarse; niveles, insignias y canje de puntos en la caja.
- **Reseñas con estrellas** y **favoritos**.
- **Panel**: ventas de 14 días, pedidos por preparar, stock bajo, gestión de pedidos (pagado → enviado → entregado, o cancelar devolviendo stock y puntos).
- Reglas configurables en `config/tienda.php`; nombre, moneda y contacto de la tienda en `resources/js/config/sitio.js`.
- El módulo de préstamos y reservas de la etapa anterior sigue en el código (rutas `/api/prestamos` y `/api/reservas`) pero ya no aparece en la web ni en el menú.
