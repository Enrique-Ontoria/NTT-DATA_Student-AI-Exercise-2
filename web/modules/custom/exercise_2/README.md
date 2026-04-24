# Exercise 2 — Custom Drupal Module

## URL DEMO
https://everisgroup-my.sharepoint.com/:v:/g/personal/pontorib_emeal_nttdata_com/IQDX35gGbo4WTb5aVKU7yX1DARWQAng06B-MhkcyUoQv-Ho?nav=eyJyZWZlcnJhbEluZm8iOnsicmVmZXJyYWxBcHAiOiJPbmVEcml2ZUZvckJ1c2luZXNzIiwicmVmZXJyYWxBcHBQbGF0Zm9ybSI6IldlYiIsInJlZmVycmFsTW9kZSI6InZpZXciLCJyZWZlcnJhbFZpZXciOiJNeUZpbGVzTGlua0NvcHkifX0&e=ynfpjy

## Supabase configuration

The Supabase URL and anon key must be configured in settings.php:

$config['exercise_2.settings']['supabase']['url'] = 'YOUR_URL';
$config['exercise_2.settings']['supabase']['anon_key'] = 'YOUR_ANON_KEY';

## 1. Overview

Este módulo personalizado de Drupal 10 proporciona un sistema de formularios con almacenamiento externo en Supabase mediante su REST API.

### ¿Qué hace el módulo?

- Expone un formulario web para capturar información de usuarios (título, descripción, email, prioridad, categoría)
- Valida los datos tanto en frontend (JavaScript) como en backend (PHP)
- Envía las submissions a Supabase mediante HTTP REST API
- Permite consultar submissions previas por email del usuario

### ¿Qué problema resuelve?

Permite a proyectos Drupal almacenar datos de formularios en una base de datos externa (Supabase) sin necesidad de configurar entidades Drupal o esquemas locales, facilitando la integración con servicios cloud modernos.

### Rutas expuestas

- **`/exercise-2/form`**: Formulario de envío de submissions
- **`/exercise-2/my-submissions`**: Consulta de submissions por email (query param `?email=user@example.com`)

### Integración externa

Utiliza **Supabase REST API** para todas las operaciones de base de datos:
- POST para crear nuevas submissions
- GET para consultar submissions existentes
- Autenticación mediante `anon_key`

---

## 2. Setup

### 2.1 Requisitos

- **Drupal 10.x**
- **PHP 8.3**
- **DDEV** (entorno de desarrollo local)
- **Supabase project activo** con:
  - Tabla `submissions` creada
  - API URL y anon key disponibles

**Esquema de tabla recomendado en Supabase:**

```sql
CREATE TABLE submissions (
  id BIGSERIAL PRIMARY KEY,
  title TEXT NOT NULL,
  description TEXT NOT NULL,
  email TEXT NOT NULL,
  priority TEXT NOT NULL,
  category TEXT NOT NULL,
  created_at TIMESTAMPTZ DEFAULT NOW()
);
```

### 2.2 Instalación del módulo

```bash
# Iniciar el entorno DDEV
ddev start

# Habilitar el módulo
ddev drush en exercise_2 -y

# Limpiar caché
ddev drush cr
```

### 2.3 Configuración Supabase

La configuración se encuentra en:

```
web/modules/custom/exercise_2/config/install/exercise_2.settings.yml
```

**Campos de configuración:**

```yaml
supabase:
  enabled: true
  url: 'https://your-project.supabase.co'
  anon_key: 'your-anon-key-here'
  table_name: 'submissions'
  timeout: 10
```

**Descripción de campos:**

- `enabled`: Activa/desactiva la integración con Supabase
- `url`: URL base de tu proyecto Supabase
- `anon_key`: Clave pública de autenticación (anon/public key)
- `table_name`: Nombre de la tabla donde se almacenan submissions
- `timeout`: Timeout en segundos para las peticiones HTTP

**Nota de seguridad:** En producción se recomienda mover el `anon_key` a `settings.php` o variables de entorno.

---

## 3. Arquitectura del módulo

### Componentes principales

#### **Exercise2Form** (Form API)
- **Ubicación:** `src/Form/Exercise2Form.php`
- Formulario Drupal que utiliza Form API
- 5 campos requeridos con validación:
  - `title` (textfield, max 60 chars)
  - `description` (textarea, max 200 chars)
  - `email` (email field)
  - `priority` (select: high, medium, low)
  - `category` (select: technical, administrative, general)
- Validación backend con mensajes en español
- Inyección del servicio `SupabaseClient`

#### **SupabaseClient** (Servicio)
- **Ubicación:** `src/Service/SupabaseClient.php`
- Servicio inyectable que encapsula la comunicación con Supabase REST API
- Métodos principales:
  - `createSubmission($data)`: POST a Supabase
  - `getSubmissionsByEmail($email)`: GET con filtro `?email=eq.xxx`
- Manejo de errores HTTP y timeouts
- Usa `GuzzleHttp\Client` para peticiones HTTP

#### **MySubmissionsController**
- **Ubicación:** `src/Controller/MySubmissionsController.php`
- Controlador que renderiza la vista de "Mis Submissions"
- Recibe email por query parameter
- Ordena resultados por `created_at DESC`
- Renderiza template Twig con datos de Supabase

#### **Librería JS personalizada**
- **Ubicación:** `js/exercise_2_form.js`
- Validación frontend en tiempo real
- Mensajes de error en español
- Validaciones:
  - Campos requeridos
  - Formato de email
  - Longitud máxima de título (60 chars)
  - Longitud máxima de descripción (200 chars)
- Uso de `data-drupal-selector` para compatibilidad con Form API

#### **Template Twig**
- **Ubicación:** `templates/my-submissions.html.twig`
- Renderiza listado de submissions en formato tabla
- Estilizado con CSS personalizado
- Muestra: título, descripción, email, prioridad, categoría, fecha

### Flujo de datos

```
[Usuario] → [Form] → [Validación JS] → [Submit]
                ↓
         [Validación PHP]
                ↓
         [SupabaseClient::createSubmission()]
                ↓
         [Supabase REST API POST]
                ↓
         [Respuesta + Mensaje Drupal]
```

---

## 4. Decisiones técnicas

### 4.1 Uso de Supabase REST en lugar de SDK

**Decisión:** Utilizar la REST API de Supabase mediante peticiones HTTP directas en lugar del SDK oficial PHP.

**Justificación:**

- **Simplicidad:** No requiere dependencias adicionales de Composer
- **Independencia del frontend:** El backend Drupal controla completamente la comunicación
- **Control total:** Mayor flexibilidad en el manejo de errores y respuestas HTTP
- **Compatibilidad:** REST API es estable y no depende de actualizaciones de SDK
- **Portabilidad:** Más fácil de adaptar a otros servicios REST similares

### 4.2 Validación doble (JS + PHP)

**Decisión:** Implementar validación tanto en JavaScript (frontend) como en PHP (backend).

**Justificación:**

- **UX mejorada:** Validación JS proporciona feedback inmediato sin recargar la página
- **Seguridad backend garantizada:** Validación PHP previene bypass de validación JS
- **Defensa en profundidad:** Nunca confiar en validación del cliente
- **Mensajes consistentes:** Ambas validaciones usan los mismos mensajes en español

### 4.3 No uso de UUID

**Decisión:** No generar UUID del lado de Drupal, confiar en IDs autogenerados por Supabase.

**Justificación:**

- **Supabase genera ID automáticamente:** La tabla usa `BIGSERIAL PRIMARY KEY`
- **Simplicidad:** No requiere lógica adicional de generación de UUID
- **Sin necesidad de idempotencia avanzada:** El caso de uso no requiere detectar duplicados
- **Trade-off aceptado:** Se acepta la posibilidad de envíos duplicados en caso de doble clic

### 4.4 Sin persistencia local

**Decisión:** No almacenar submissions en base de datos local de Drupal.

**Justificación:**

- **Supabase es única fuente de datos:** Single source of truth
- **Sin redundancia:** Evita sincronización entre dos bases de datos
- **Simplicidad arquitectónica:** Menos complejidad en el modelo de datos
- **Trade-off aceptado:** Si Supabase falla, no hay backup local

**Implicación:** Si Supabase está caído, el formulario no funcionará.

### 4.5 Uso de data-drupal-selector en JS

**Decisión:** Usar `data-drupal-selector` en lugar de `id` o `name` para seleccionar campos en JavaScript.

**Justificación:**

- **Compatibilidad con Drupal Form API:** Los atributos `name` pueden ser dinámicos
- **Estabilidad:** `data-drupal-selector` no cambia aunque el formulario se reconstruya
- **Best practice de Drupal:** Método recomendado para manipular formularios con JS
- **Evita problemas con AJAX:** Compatible con formularios que usan AJAX

---

## 5. Flujo funcional

### 5.1 Envío del formulario

**Paso 1: Validación frontend**

1. Usuario completa el formulario
2. Al perder foco o al enviar, JavaScript valida:
   - Campos requeridos no vacíos
   - Email con formato válido
   - Título máximo 60 caracteres
   - Descripción máxima 200 caracteres
3. Muestra mensajes de error en español si hay problemas
4. Previene envío si hay errores de validación

**Paso 2: Validación backend**

1. Drupal recibe el POST del formulario
2. `Exercise2Form::validateForm()` valida:
   - Campos requeridos
   - Formato de email con `filter_var`
   - Longitud máxima de título y descripción
3. Si hay errores, muestra mensajes en español con `$form_state->setErrorByName()`

**Paso 3: Envío a Supabase**

1. `Exercise2Form::submitForm()` recopila los datos validados
2. Llama a `SupabaseClient::createSubmission($data)`
3. El servicio hace POST a Supabase REST API:
   ```
   POST https://your-project.supabase.co/rest/v1/submissions
   Headers:
     - apikey: {anon_key}
     - Authorization: Bearer {anon_key}
     - Content-Type: application/json
     - Prefer: return=representation
   Body:
     {
       "title": "...",
       "description": "...",
       "email": "...",
       "priority": "...",
       "category": "..."
     }
   ```

**Paso 4: Manejo de respuestas**

- **Success (201):** `\Drupal::messenger()->addMessage('¡Enviado correctamente!')`
- **Error HTTP:** Captura excepción, muestra mensaje de error
- **Timeout:** Manejo de `ConnectException`

### 5.2 Consulta "My Submissions"

**Paso 1: Usuario introduce email**

- Ruta: `/exercise-2/my-submissions?email=user@example.com`
- El email se pasa como query parameter

**Paso 2: Petición a Supabase**

1. `MySubmissionsController::content()` obtiene el email del query param
2. Llama a `SupabaseClient::getSubmissionsByEmail($email)`
3. El servicio hace GET a Supabase:
   ```
   GET https://your-project.supabase.co/rest/v1/submissions?email=eq.user@example.com&order=created_at.desc
   Headers:
     - apikey: {anon_key}
     - Authorization: Bearer {anon_key}
   ```

**Paso 3: Orden por fecha**

- Query param: `order=created_at.desc`
- Las submissions más recientes aparecen primero

**Paso 4: Render Twig**

1. Controller pasa los datos al template `my-submissions.html.twig`
2. Template renderiza tabla HTML con:
   - Título
   - Descripción
   - Email
   - Prioridad
   - Categoría
   - Fecha de creación (formateada)
3. Si no hay resultados, muestra mensaje "No submissions found"

---

## 6. Limitaciones conocidas

### 6.1 No hay sistema de retry persistente

**Descripción:** Si el envío a Supabase falla por error de red temporal, no hay reintento automático.

**Impacto:** El usuario debe volver a enviar manualmente el formulario.

**Alternativa:** Implementar Queue API de Drupal para reintentos automáticos.

### 6.2 No hay almacenamiento local en caso de fallo

**Descripción:** Si Supabase está caído, los datos del formulario se pierden.

**Impacto:** No hay backup ni recuperación de datos.

**Alternativa:** Almacenar temporalmente en base de datos local antes de enviar a Supabase.

### 6.3 No hay autenticación por usuario Drupal

**Descripción:** El formulario no está vinculado a usuarios autenticados de Drupal.

**Impacto:** Cualquier usuario con permiso `access content` puede enviar submissions.

**Alternativa:** Vincular submissions al `uid` del usuario actual y filtrar por usuario en "My Submissions".

### 6.4 Se usa anon_key (no service role)

**Descripción:** Se utiliza la clave pública `anon_key` en lugar de `service_role_key`.

**Impacto:** 
- Limitaciones de Row Level Security (RLS) de Supabase
- Menos privilegios en operaciones de base de datos

**Alternativa:** Usar `service_role_key` desde backend (nunca exponerlo al frontend).

### 6.5 No hay paginación avanzada

**Descripción:** La consulta "My Submissions" devuelve todos los registros sin paginación.

**Impacto:** Si un usuario tiene muchas submissions, el rendimiento puede degradarse.

**Alternativa:** Implementar paginación con `limit` y `offset` en la API de Supabase.

### 6.6 No hay protección contra duplicados

**Descripción:** Un usuario puede enviar el mismo formulario múltiples veces (doble clic).

**Impacto:** Posibles entradas duplicadas en la base de datos.

**Alternativa:** Implementar UUID del lado del cliente y validar duplicados en backend.

### 6.7 No hay tests automatizados

**Descripción:** El módulo no incluye PHPUnit tests ni tests funcionales.

**Impacto:** Cambios futuros pueden introducir regresiones sin detectar.

**Alternativa:** Añadir tests unitarios para `SupabaseClient` y tests funcionales para el formulario.

---

## 7. Mejoras futuras posibles

### Implementar Queue API para retry automático

Usar el sistema de colas de Drupal para gestionar reintentos en caso de fallos de red:

```php
$queue = \Drupal::queue('exercise_2_submissions');
$queue->createItem($data);
```

### Añadir UUID para idempotencia

Generar UUID único por submission para prevenir duplicados:

```php
$uuid = \Drupal::service('uuid')->generate();
$data['uuid'] = $uuid;
```

### Añadir autenticación por usuario Drupal

Vincular submissions a usuarios autenticados:

```php
$data['drupal_uid'] = \Drupal::currentUser()->id();
```

### Añadir paginación real

Implementar paginación en la consulta de submissions:

```php
$limit = 20;
$offset = ($page - 1) * $limit;
$url = $supabase_url . "/rest/v1/submissions?email=eq.$email&order=created_at.desc&limit=$limit&offset=$offset";
```

### Implementar tests PHPUnit

Añadir cobertura de tests para el módulo:

```php
// tests/src/Unit/SupabaseClientTest.php
public function testCreateSubmissionSuccess() {
  // Test unitario del servicio
}
```

### Mover anon_key a settings.php

Mejorar la seguridad moviendo credenciales a configuración de Drupal:

```php
// settings.php
$config['exercise_2.settings']['supabase']['anon_key'] = getenv('SUPABASE_ANON_KEY');
```

---

## 8. Autor y contexto

**Tipo de proyecto:** Proyecto académico / Ejercicio técnico

**Tecnologías principales:**
- **Drupal 10.x** - CMS y framework PHP
- **Supabase** - Backend-as-a-Service (BaaS) con PostgreSQL
- **DDEV** - Entorno de desarrollo local basado en Docker

**Propósito educativo:**
Este módulo fue desarrollado como ejercicio técnico para demostrar:
- Integración de Drupal con servicios externos mediante REST API
- Implementación de Form API con validación doble
- Arquitectura de servicios inyectables en Drupal
- Manejo de configuración YAML
- Desarrollo de módulos personalizados siguiendo estándares de Drupal

**Alcance:**
El módulo está diseñado con fines educativos y de demostración. Para uso en producción, se recomienda implementar las mejoras sugeridas en la sección 7 y realizar una auditoría de seguridad completa.

---

**Desarrollado con:** Drupal 10, PHP 8.3, Supabase REST API, JavaScript ES6

**Licencia:** Educational use

The Supabase anon key must be configured in settings.php.
It is not committed for security reasons.
