# Guía de Contribución

## Configuración del Entorno de Desarrollo

### Requisitos Previos

- PHP 8.3+
- Composer 2.x
- Node.js 20+ LTS
- npm o pnpm
- Git

### Setup Inicial

```bash
# 1. Clonar repositorio
git clone <repo-url>
cd minimarket

# 2. Instalar dependencias PHP
composer install

# 3. Instalar dependencias Node
npm install
# o
pnpm install

# 4. Configurar entorno
cp .env.example .env
php artisan key:generate

# 5. Configurar base de datos
# SQLite ya configurado por defecto
php artisan migrate --seed

# 6. Iniciar servidor desarrollo
composer run dev
# En otra terminal
npm run dev
```

### Verificar Instalación

```bash
# Backend tests
php artisan test

# Frontend types
npm run types:check

# Linting
composer run lint:check
npm run check
```

## Flujo de Trabajo

### 1. Crear Branch

```bash
git checkout develop
git pull origin develop
git checkout -b feature/nombre-descriptivo
```

**Convenciones de branches:**

- `feature/` - Nuevas funcionalidades
- `bugfix/` - Corrección de bugs
- `hotfix/` - Fixes urgentes para producción
- `refactor/` - Refactorización sin cambios funcionales
- `test/` - Agregar o actualizar tests

### 2. Desarrollo

#### Backend (PHP)

**Crear controller:**

```bash
php artisan make:controller ProductController --resource
```

**Crear model:**

```bash
php artisan make:model Product -mfs
# -m: migration
# -f: factory
# -s: seeder
```

**Crear request:**

```bash
php artisan make:request ProductRequest
```

**Crear test:**

```bash
php artisan make:test ProductTest
# o unit test
php artisan make:test ProductTest --unit
```

#### Frontend (Vue + TypeScript)

**Estructura de componente:**

```vue
<script setup lang="ts">
import { ref, computed } from 'vue';
import type { Product } from '@/types';

interface Props {
    product: Product;
}

const props = defineProps<Props>();

const quantity = ref(1);
const subtotal = computed(() => props.product.price * quantity.value);
</script>

<template>
    <div class="product-card">
        <h3>{{ product.name }}</h3>
        <p>${{ subtotal }}</p>
    </div>
</template>
```

**Crear types:**

```typescript
// resources/js/types/index.ts
export interface Product {
    id: number;
    name: string;
    price: number;
    stock: number;
}
```

### 3. Testing

#### Backend Tests (Pest)

```php
// tests/Feature/ProductTest.php
use App\Models\Product;
use App\Models\User;

test('usuario puede ver sus productos', function () {
    $user = User::factory()->create();
    $products = Product::factory(3)
        ->for($user->tenant)
        ->create();

    $response = $this->actingAs($user)
        ->get('/products');

    $response->assertOk();
    $response->assertInertia(fn ($page) =>
        $page->component('Products/Index')
            ->has('products.data', 3)
    );
});

test('usuario no puede ver productos de otro tenant', function () {
    $user1 = User::factory()->create(['tenant_id' => 1]);
    $user2 = User::factory()->create(['tenant_id' => 2]);

    Product::factory()->create(['tenant_id' => 2]);

    $this->actingAs($user1);

    expect(Product::count())->toBe(0);
});
```

#### Frontend Tests (Vitest)

```typescript
// resources/js/tests/product.test.ts
import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import ProductCard from '@/components/ProductCard.vue';

describe('ProductCard', () => {
    it('muestra el nombre del producto', () => {
        const wrapper = mount(ProductCard, {
            props: {
                product: {
                    id: 1,
                    name: 'Test Product',
                    price: 10.0,
                    stock: 100,
                },
            },
        });

        expect(wrapper.text()).toContain('Test Product');
    });
});
```

### 4. Linting y Formateo

```bash
# PHP (Pint)
composer run lint        # Fix automático
composer run lint:check  # Solo verificar

# TypeScript/Vue (Vite Plus)
npm run check           # Lint + fix
npm run types:check     # Solo TypeScript

# TypeScript strict
npm run types:check
```

### 5. Commit

**Usar Conventional Commits:**

```bash
git add .
git commit -m "feat: agregar subida de imágenes de productos"
```

**Tipos de commit:**

- `feat:` - Nueva funcionalidad
- `fix:` - Corrección de bug
- `refactor:` - Refactorización (sin cambio funcional)
- `test:` - Agregar o actualizar tests
- `docs:` - Documentación
- `style:` - Formateo (sin cambio código)
- `perf:` - Mejora de performance
- `chore:` - Mantenimiento (deps, config)

**Ejemplos:**

```bash
git commit -m "feat: agregar filtro por categoría en productos"
git commit -m "fix: corregir cálculo de total en carrito"
git commit -m "refactor: extraer MediaService de ProductController"
git commit -m "test: agregar tests de multi-tenant isolation"
git commit -m "docs: actualizar README con instrucciones AWS"
```

### 6. Push y Pull Request

```bash
git push origin feature/nombre-descriptivo
```

**En GitHub/GitLab:**

1. Crear Pull Request desde tu branch a `develop`
2. Asignar reviewers
3. Esperar CI passing
4. Resolver comentarios
5. Merge (squash)

## Estándares de Código

### PHP

**Seguir PSR-12 + Laravel conventions:**

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('Products/Index', [
            'products' => Product::with('category')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function store(ProductRequest $request)
    {
        $product = Product::create($request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto creado exitosamente');
    }
}
```

**No permitido:**

- Variables sin tipo
- Métodos sin return type
- Mixed types sin justificación
- Código comentado (usar Git)

### TypeScript

**Strict mode habilitado:**

```typescript
// ✅ Correcto
interface User {
    id: number;
    name: string;
    email: string;
}

function getUser(id: number): Promise<User> {
    return fetch(`/api/users/${id}`).then((r) => r.json());
}

// ❌ Incorrecto
function getUser(id: any): any {
    // No usar 'any'
    return fetch(`/api/users/${id}`).then((r) => r.json());
}
```

### Vue

**Composition API + TypeScript:**

```vue
<script setup lang="ts">
// ✅ Correcto
import { ref } from 'vue';

interface Props {
    title: string;
    count?: number;
}

const props = withDefaults(defineProps<Props>(), {
    count: 0,
});

const localCount = ref(props.count);
</script>

<template>
    <div>
        <h1>{{ title }}</h1>
        <p>{{ localCount }}</p>
    </div>
</template>
```

**No usar Options API en código nuevo.**

### CSS/Tailwind

**Usar clases utility de Tailwind:**

```vue
<!-- ✅ Correcto -->
<button class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
  Guardar
</button>

<!-- ❌ Evitar custom CSS innecesario -->
<button class="btn-primary">
  Guardar
</button>

<style>
.btn-primary {
    padding: 0.5rem 1rem;
    background: #2563eb;
    color: white;
    border-radius: 0.25rem;
}
</style>
```

**Usar `@apply` solo para componentes muy reutilizados.**

## Multi-Tenant

### Siempre usar scope

**Todos los modelos deben usar `BelongsToTenant`:**

```php
use App\Concerns\BelongsToTenant;

class Product extends Model
{
    use BelongsToTenant;  // ✅ OBLIGATORIO

    // ...
}
```

**Testing multi-tenant:**

```php
test('usuario no accede a datos de otro tenant', function () {
    $user1 = User::factory()->create(['tenant_id' => 1]);
    $user2 = User::factory()->create(['tenant_id' => 2]);

    $product = Product::factory()->create(['tenant_id' => 2]);

    $this->actingAs($user1);

    // Debe fallar o retornar 404
    $response = $this->get("/products/{$product->id}");
    $response->assertNotFound();
});
```

## Seguridad

### Input Validation

**Siempre usar FormRequest:**

```php
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // O lógica de autorización
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ];
    }
}
```

### File Uploads

```php
// ✅ Correcto - Validar y renombrar
$request->validate([
    'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
]);

$path = $request->file('image')->store('products', 's3');

// ❌ Incorrecto - Usar nombre original
$path = $request->file('image')->storeAs(
    'products',
    $request->file('image')->getClientOriginalName(),
    's3'
);
```

### Autorización

```php
// Controller
public function update(ProductRequest $request, Product $product)
{
    $this->authorize('update', $product);

    $product->update($request->validated());

    return redirect()->route('products.index');
}

// Policy
public function update(User $user, Product $product): bool
{
    return $user->tenant_id === $product->tenant_id;
}
```

## Performance

### Evitar N+1 Queries

```php
// ✅ Correcto
$products = Product::with('category', 'supplier')->get();

// ❌ Incorrecto
$products = Product::all(); // N+1 en $product->category
```

### Pagination

```php
// ✅ Correcto
$products = Product::latest()->paginate(15);

// ❌ Incorrecto para listas grandes
$products = Product::all();
```

### Frontend Performance

```typescript
// ✅ Lazy loading de rutas
const routes = [
    {
        path: '/products',
        component: () => import('@/pages/Products/Index.vue'),
    },
];

// ❌ Import síncrono
import ProductIndex from '@/pages/Products/Index.vue';
```

## Code Review Checklist

### Para el Autor

- [ ] Tests pasando (backend + frontend)
- [ ] Lint sin errores
- [ ] TypeScript sin errores
- [ ] Multi-tenant verificado
- [ ] N+1 queries resueltas
- [ ] Documentación actualizada
- [ ] Migraciones reversibles
- [ ] Seeders actualizados

### Para el Reviewer

- [ ] Código legible y mantenible
- [ ] Tests cubren casos edge
- [ ] Validación de inputs
- [ ] Autorización implementada
- [ ] Performance aceptable
- [ ] Sin hardcoded values
- [ ] Error handling apropiado
- [ ] Logs informativos

## Troubleshooting

### Backend

```bash
# Limpiar caché
php artisan optimize:clear

# Regenerar autoload
composer dump-autoload

# Reset database
php artisan migrate:fresh --seed

# Ver queries
php artisan telescope
```

### Frontend

```bash
# Limpiar node_modules
rm -rf node_modules package-lock.json
npm install

# Limpiar cache Vite
rm -rf node_modules/.vite

# Verificar types
npm run types:check
```

## Recursos

- [Laravel Docs](https://laravel.com/docs)
- [Vue 3 Docs](https://vuejs.org/)
- [Inertia.js Docs](https://inertiajs.com/)
- [TypeScript Handbook](https://www.typescriptlang.org/docs/)
- [Tailwind CSS Docs](https://tailwindcss.com/docs)
- [Pest PHP Docs](https://pestphp.com/docs)

---

¿Dudas? Contacta al Tech Lead o abre un issue.
