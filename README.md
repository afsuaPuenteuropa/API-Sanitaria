# API Sanitaria - Gestión de datos médicos

API REST desarrollada en Laravel 13 para simular la gestión de datos médicos de un servicio público de salud. La autenticación es stateless: utiliza tokens opacos almacenados en base de datos, sin sesiones.

## Características

- Registro y login con generación de tokens únicos.
- Middleware de token para rutas privadas.
- Middleware de rol para separar pacientes y médicos.
- Datos biométricos: peso, altura y alergias.
- Historial médico vinculado a pacientes y médicos.
- Respuestas JSON unificadas: `success`, `message`, `data`.
- Colección de Postman con todos los endpoints y pruebas automatizadas.

## Requisitos

- PHP 8.3 o superior
- Composer
- Node.js y npm
- SQLite (configuración por defecto)

## Instalación

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build
```

En Linux/macOS, reemplace `copy` por `cp`.

La base de datos SQLite se crea en `database/database.sqlite` mediante `migrate:fresh --seed`.

## Usuarios de prueba

| Rol | Nombre | Email | Contraseña |
|---|---|---|---|
| Médico | Dra. Elena Martínez | `medico@salud.test` | `Medico123!` |
| Paciente | Juan Pérez | `paciente@salud.test` | `Paciente123!` |
| Paciente | María López | `paciente2@salud.test` | `Paciente123!` |

El seeder también crea entradas de historial médico de ejemplo para ambos pacientes.

## Endpoints

| Método | Ruta | Acceso |
|---|---|---|
| POST | `/api/register` | Público |
| POST | `/api/login` | Público |
| POST | `/api/logout` | Token |
| GET | `/api/patient/profile` | Token + paciente |
| GET | `/api/patient/history` | Token + paciente |
| PATCH | `/api/patient/biometrics` | Token + paciente |
| GET | `/api/doctor/patients/{patient}` | Token + médico |
| POST | `/api/doctor/patients/{patient}/medical-records` | Token + médico |
| PATCH | `/api/doctor/patients/{patient}/allergies` | Token + médico |

El token puede enviarse mediante `Authorization: Bearer <token>`, `X-API-Token` o el parámetro `api_token`.

## Pruebas con Postman

Importar en Postman:

```text
postman/API-Sanitaria.postman_collection.json
postman/API-Sanitaria.postman_environment.json
```

Seleccionar el environment **API Sanitaria - Local (Herd)** y ejecutar **Run collection**.

Resultado esperado:

```text
22 requests
44 test-scripts
67 assertions
0 failures
```

También se puede ejecutar con Newman:

```bash
npx --yes newman run postman/API-Sanitaria.postman_collection.json -e postman/API-Sanitaria.postman_environment.json
```

La colección encadena tokens e IDs automáticamente. Conviene restaurar los datos con `php artisan migrate:fresh --seed` antes de cada ejecución.

## Documentación detallada

Consulte [API_README.md](API_README.md) para ver los ejemplos de peticiones, respuestas, estructura de la base de datos y decisiones de seguridad.
