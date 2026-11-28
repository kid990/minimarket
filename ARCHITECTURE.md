# Arquitectura - SaaS Minimarket

## Stack Técnico

### Backend

- **Framework:** Laravel 13.17
- **PHP:** 8.3+
- **Base de datos:** SQLite (dev) / MySQL (prod)
- **Autenticación:** Laravel Fortify
- **Storage:** AWS S3 + CloudFront

### Frontend

- **Framework:** Vue 3.5 (Composition API)
- **Bridge:** Inertia.js 3.0
- **Build:** Vite+ 8.3
- **Tipos:** TypeScript 5.2
- **UI:** Tailwind CSS 4.1 (Oxide)
- **Componentes:** Reka UI + Shadcn
- **Estado:** Pinia 2.x
- **Iconos:** Lucide Vue

### Testing

- **Backend:** Pest PHP 5.3
- **Frontend:** Vitest 2.x
- **E2E:** Playwright (opcional)

## Principios Arquitectónicos

### 1. Multi-Tenant

- Scope global `tenant_id` en todos los modelos
- Trait `BelongsToTenant` para isolation automático
- Validación de acceso en Policies

### 2. Separation of Concerns

- **Controllers:** Orquestación y validación
- **Services:** Lógica de negocio compleja
- **Models:** Lógica de datos y relaciones
- **Resources/Pages:** Presentación (Vue)

### 3. Type Safety

- TypeScript strict mode en frontend
- Larastan level 5+ en backend
- Type hints en PHP
- Interfaces compartidas

### 4. Performance First

- Eager loading para evitar N+1
- Code splitting en frontend
- Lazy loading de rutas Vue
- CDN para assets estáticos
- Caché de queries frecuentes

### 5. Security

- CSRF protection (Inertia automático)
- XSS prevention (Vue automático)
- SQL injection prevention (Eloquent)
- Input validation (FormRequest)
- Autorización (Policies)

## Estructura de Directorios

```
app/
├── Actions/              # Acciones atómicas (login, register)
├── Concerns/             # Traits compartidos
├── Http/
│   ├── Controllers/      # Controllers Inertia
│   ├── Middleware/       # Middleware custom
│   └── Requests/         # Form Requests
├── Models/               # Eloquent models
├── Policies/             # Authorization policies
└── Services/             # Business logic
    └── Media/            # Servicio de media (S3)

resources/
├── css/
│   └── app.css           # Tailwind imports
├── js/
│   ├── app.ts            # Entry point
│   ├── components/       # Componentes Vue reutilizables
│   ├── layouts/          # Layouts (AppLayout, etc)
│   ├── pages/            # Páginas Inertia
│   ├── stores/           # Pinia stores
│   ├── types/            # TypeScript types
│   └── utils/            # Utilities
└── views/
    └── app.blade.php     # Layout HTML base

database/
├── factories/            # Model factories
├── migrations/           # Database migrations
└── seeders/              # Database seeders

tests/
├── Feature/              # Feature tests
└── Unit/                 # Unit tests
```

## Flujo de Request

### Request Inertia (SPA)

```
Browser → Inertia Request
         ↓
    Laravel Router
         ↓
    Middleware (auth, tenant)
         ↓
    Controller
         ↓
    Service (opcional)
         ↓
    Model → Database
         ↓
    Inertia::render()
         ↓
    JSON Response → Browser
         ↓
    Vue Component Render
```

### Form Submission

```
Vue Form (@submit)
         ↓
    useForm() → Inertia
         ↓
    POST/PUT → Laravel
         ↓
    FormRequest Validation
         ↓
    Controller Action
         ↓
    Service → Model
         ↓
    Flash Message + Redirect
         ↓
    Inertia Update → Vue
```

## Patrones de Diseño

### Repository Pattern (Opcional)

No implementado por defecto. Eloquent es suficientemente abstracto.
Usar Services para lógica compleja.

### Service Pattern

Para lógica de negocio que involucra múltiples modelos:

- `MediaService`: Gestión de imágenes S3
- `SalesService`: Cálculos de ventas
- `ReportService`: Generación de reportes

### Form Request Pattern

Validación centralizada:

```php
class ProductRequest extends FormRequest
{
    public function rules(): array { ... }
    public function authorize(): bool { ... }
}
```

### Resource Pattern (Inertia)

Transformación de datos para frontend:

```php
return Inertia::render('Products/Index', [
    'products' => Product::query()
        ->paginate(15)
        ->through(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            // ...
        ]),
]);
```

## Convenciones

### Naming

- **Controllers:** `ProductController`, `SaleController`
- **Models:** Singular `Product`, `Sale`
- **Tables:** Plural `products`, `sales`
- **Routes:** `/products`, `/sales`
- **Components Vue:** PascalCase `ProductCard.vue`
- **Composables:** camelCase `useCart.ts`
- **Types:** PascalCase `Product`, `Sale`

### Git

- **Branches:** `feature/nombre`, `bugfix/nombre`, `hotfix/nombre`
- **Commits:** Conventional Commits
    - `feat: agregar subida de imágenes`
    - `fix: corregir cálculo de total`
    - `refactor: extraer MediaService`
    - `test: agregar tests de carrito`

### TypeScript

- Interfaces para shapes de datos
- Types para unions/helpers
- Strict mode habilitado
- No `any` permitido

## Decisiones Arquitectónicas (ADRs)

### ADR-001: Elegir Inertia sobre API REST

**Contexto:** Necesitamos SPA sin complejidad de API separada.
**Decisión:** Usar Inertia.js como bridge.
**Consecuencias:**

- ✅ Menos código (no duplicar validación)
- ✅ Mantiene routing Laravel
- ✅ Multi-tenant automático
- ❌ No sirve para apps móviles nativas

### ADR-002: Vue 3 sobre React

**Contexto:** Elegir framework frontend.
**Decisión:** Vue 3 con Composition API.
**Consecuencias:**

- ✅ Curva aprendizaje baja
- ✅ Ecosistema Laravel maduro
- ✅ Reactividad excelente para POS
- ❌ Ecosistema menor que React

### ADR-003: S3 para almacenamiento de media

**Contexto:** Necesitamos almacenar imágenes escalablemente.
**Decisión:** AWS S3 + CloudFront CDN.
**Consecuencias:**

- ✅ Escalable infinitamente
- ✅ CDN global
- ✅ Económico (<$50/mes)
- ❌ Dependencia cloud
- ❌ Configuración inicial

### ADR-004: SQLite en desarrollo, MySQL en producción

**Contexto:** Base de datos para dev vs prod.
**Decisión:** SQLite local, MySQL en prod.
**Consecuencias:**

- ✅ Setup instantáneo dev
- ✅ No requiere Docker
- ⚠️ Diferencias sintaxis menor
- ⚠️ Probar en MySQL antes deploy

## Seguridad

### Autenticación

- Fortify para login/register
- Session-based auth
- Remember me token
- Password reset

### Autorización

- Policies por modelo
- Gates para acciones globales
- Middleware para rutas

### Multi-Tenant Security

```php
// Global scope aplicado automáticamente
trait BelongsToTenant {
    protected static function bootBelongsToTenant() {
        static::addGlobalScope('tenant', function ($builder) {
            if (auth()->check()) {
                $builder->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }
}
```

### Input Validation

- FormRequest para validación
- Sanitización automática Laravel
- CSRF tokens (Inertia)

### File Upload Security

- Validación tipo MIME
- Límite tamaño (4MB)
- Renombrado a UUID
- Storage en S3 (no filesystem local)

## Performance

### Backend

- Eager loading: `->with('category')`
- Chunk para queries grandes
- Queue para tareas pesadas
- Cache para datos estáticos

### Frontend

- Code splitting por ruta
- Lazy loading componentes
- Debounce en búsquedas
- Virtual scrolling para listas grandes

### Database

- Índices en foreign keys
- Índices en columnas de búsqueda
- Soft deletes para auditoría

## Monitoreo

### Local (Development)

- Laravel Debugbar
- Laravel Telescope
- Vite HMR logs

### Producción

- Sentry para errores
- Logs estructurados
- AWS CloudWatch

## Deployment

### Build Process

```bash
# Backend
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Frontend
npm run build

# Migrations
php artisan migrate --force
```

### Checklist

- [ ] Tests pasando
- [ ] .env configurado
- [ ] AWS credentials
- [ ] Database migrated
- [ ] Assets built
- [ ] Cache cleared

## Mantenimiento

### Actualizaciones

- Laravel: Seguir guías oficiales
- Dependencias: Renovate/Dependabot
- Node: LTS versions solamente

### Backups

- Database: Diario automático
- S3: Versionado habilitado
- Code: Git repository

---

**Versión:** 1.0  
**Última actualización:** 27 Nov 2026
