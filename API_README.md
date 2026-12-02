# API Sanitaria

API REST desarrollada en Laravel 13 para simular la gestión de datos médicos de un servicio público de salud. No utiliza sesiones: la autenticación se basa en tokens opacos asociados a cada usuario.

## Puesta en marcha

```bash
php artisan migrate:fresh --seed
php artisan serve
```

La base de datos local es SQLite (`database/database.sqlite`). La colección de Postman apunta por defecto al dominio de Herd:

```text
http://api-sanitaria-02-12-2026.test
```

Si se levanta la aplicación con `php artisan serve`, cambie la variable `baseUrl` de la colección por `http://127.0.0.1:8000`.

## Usuarios de prueba

| Rol | Nombre | Email | Contraseña |
|---|---|---|---|
| Médico | Dra. Elena Martínez | `medico@salud.test` | `Medico123!` |
| Paciente | Juan Pérez | `paciente@salud.test` | `Paciente123!` |
| Paciente | María López | `paciente2@salud.test` | `Paciente123!` |

El seeder crea además historiales médicos de ejemplo para ambos pacientes. El registro público siempre crea usuarios con rol `paciente`; los médicos se crean mediante el seeder.

## Autenticación

`POST /api/login` devuelve un token único. El token se guarda hasheado (SHA-256) en la tabla `api_tokens` y tiene una vigencia de 30 días.

Las rutas protegidas aceptan el token en cualquiera de estas formas:

```http
Authorization: Bearer <token>
X-API-Token: <token>
```

También se acepta como parámetro `api_token` en la URL o en el cuerpo de la petición.

```http
GET /api/patient/profile?api_token=<token>
```

`POST /api/logout` revoca el token utilizado en la petición.

## Endpoints

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/api/register` | Público | Registra un paciente y devuelve un token. |
| POST | `/api/login` | Público | Valida credenciales y devuelve un token. |
| POST | `/api/logout` | Token | Revoca el token actual. |
| GET | `/api/patient/profile` | Token + paciente | Consulta los datos y biometría del paciente autenticado. |
| GET | `/api/patient/history` | Token + paciente | Consulta el historial médico del paciente autenticado. |
| PATCH | `/api/patient/biometrics` | Token + paciente | Actualiza el peso y/o la altura del paciente. |
| GET | `/api/doctor/patients/{patient}` | Token + médico | Consulta la ficha y el historial completo de un paciente. |
| POST | `/api/doctor/patients/{patient}/medical-records` | Token + médico | Añade una entrada al historial del paciente. |
| PATCH | `/api/doctor/patients/{patient}/allergies` | Token + médico | Modifica las alergias del paciente. |

### Registro

```http
POST /api/register
Content-Type: application/json
```

```json
{
  "name": "Paciente de Prueba",
  "email": "nuevo.paciente@salud.test",
  "password": "Paciente123!",
  "password_confirmation": "Paciente123!",
  "weight": 68.5,
  "height": 1.70,
  "allergies": "Ninguna conocida"
}
```

### Actualizar biometría

```http
PATCH /api/patient/biometrics
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{
  "weight": 74.2,
  "height": 1.77
}
```

Se debe enviar al menos uno de los dos campos. El peso se expresa en kilogramos (1 a 500) y la altura en metros (0.5 a 2.5).

### Añadir entrada al historial

```http
POST /api/doctor/patients/2/medical-records
Authorization: Bearer <token-de-medico>
Content-Type: application/json
```

```json
{
  "date": "2026-12-02",
  "diagnosis": "Chequeo preventivo",
  "treatment": "Control de presión arterial y perfil lipídico",
  "notes": "Entrada creada desde Postman."
}
```

### Modificar alergias

```http
PATCH /api/doctor/patients/2/allergies
Authorization: Bearer <token-de-medico>
Content-Type: application/json
```

```json
{
  "allergies": "Penicilina y sulfonamidas"
}
```

## Formato de respuesta unificado

Todas las respuestas utilizan la estructura `success`, `message` y `data`.

Respuesta exitosa:

```json
{
  "success": true,
  "message": "Datos del paciente obtenidos correctamente.",
  "data": {
    "user": {
      "id": 2,
      "name": "Juan Pérez",
      "email": "paciente@salud.test",
      "role": "paciente",
      "weight": 72.5,
      "height": 1.76,
      "allergies": "Penicilina"
    }
  }
}
```

Respuesta de error de validación (HTTP 422):

```json
{
  "success": false,
  "message": "Los datos enviados no son válidos.",
  "data": {
    "errors": {
      "weight": ["The weight field must be between 1 and 500."]
    }
  }
}
```

Errores cubiertos por los middlewares y el manejador global:

- `401` token ausente, inválido, expirado o revocado.
- `403` rol insuficiente (un paciente intenta acceder a rutas de médico o viceversa).
- `404` paciente o recurso inexistente.
- `422` errores de validación.
- `500` error inesperado, sin exponer detalles internos.

## Pruebas con Postman

Archivos incluidos:

```text
postman/API-Sanitaria.postman_collection.json
postman/API-Sanitaria.postman_environment.json
```

1. Importar la colección y el environment en Postman.
2. Seleccionar el environment `API Sanitaria - Local (Herd)`.
3. Ejecutar la colección completa con **Run collection**.

La colección encadena automáticamente los tokens, el ID del paciente, el ID del médico y el ID de la entrada creada. El registro usa un email con marca de tiempo, por lo que puede ejecutarse repetidamente sin conflictos. Conviene restaurar los datos con `php artisan migrate:fresh --seed` antes de cada ejecución.

También se puede ejecutar con Newman, el runner oficial de Postman:

```bash
npx --yes newman run postman/API-Sanitaria.postman_collection.json -e postman/API-Sanitaria.postman_environment.json
```

Resultado de la última ejecución:

- 22 peticiones ejecutadas.
- 44 scripts de prueba.
- 67 aserciones aprobadas.
- 0 fallos.

Las pruebas cubren los endpoints públicos y privados, el registro, los tres mecanismos de envío de token (Bearer, `X-API-Token` y `api_token`), los errores `401`, `403`, `404` y `422`, la actualización de biometría, la creación de historial, la modificación de alergias y la revocación del token mediante logout.

## Estructura relevante

```text
app/Http/Controllers/Api/     Controladores de autenticación, paciente y médico
app/Http/Middleware/          EnsureApiToken y EnsureRole
app/Http/Resources/           Serialización de usuarios e historiales
app/Models/                   User, ApiToken y MedicalRecord
database/migrations/          Campos médicos, tokens e historial
database/seeders/             HealthDemoSeeder con datos de prueba
routes/api.php                Rutas de la API
```

## Decisiones de seguridad

- Los tokens se almacenan únicamente como hash SHA-256; el valor en claro solo se devuelve al crearlo.
- El registro público no permite elegir el rol, evitando la escalada de privilegios.
- Las contraseñas se almacenan con el cast `hashed` de Laravel.
- Los pacientes solo pueden modificar su propio peso y altura; las alergias solo las modifica un médico.
- El middleware de rol se aplica tanto a las rutas de paciente como a las de médico.
