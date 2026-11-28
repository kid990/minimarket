# 🚀 Quick Start - SaaS Minimarket

## 1️⃣ Instalación Inicial (una sola vez)

```bash
# Instalar dependencias PHP
composer install

# Instalar dependencias Node
npm install

# Configurar .env
cp .env.example .env

# Generar app key
php artisan key:generate

# Crear base de datos y seeders
php artisan migrate:fresh --seed
```

## 2️⃣ Iniciar Desarrollo

**Terminal 1 - Backend:**

```bash
composer run dev
```

**Terminal 2 - Frontend:**

```bash
npm run dev
```

## 3️⃣ Acceder a la App

- 🌐 URL: http://localhost:8000
- 📧 Email: `demo@example.com`
- 🔐 Password: `password`

## 4️⃣ Funcionalidades Disponibles

### ✅ Completadas

- Login/Logout (Fortify)
- Dashboard (placeholder)
- **Productos CRUD** ← Funcional 100%
    - Listar productos
    - Crear producto (con imagen S3)
    - Editar producto
    - Eliminar producto
- Multi-tenant isolation (verificado)
- Responsivo (mobile + desktop)

### ⏳ Próximas (Fase 4)

- Categorías CRUD
- Clientes/Proveedores
- Compras/Ventas
- POS Interactivo
- Dashboard con gráficas
- Reportes

---

## 🧪 Verificar que todo Funciona

### Tests Backend

```bash
php artisan test
# Debe mostrar: 11 passed
```

### Tests Frontend

```bash
npm run test
# Debe mostrar: 3+ passed
```

### Tipos TypeScript

```bash
npm run types:check
# Debe mostrar: 0 errors
```

### Linting

```bash
composer run lint:check
npm run check
# Ambos sin errores
```

---

## 📸 Flujos de Uso

### Crear un Producto

1. Haz login
2. Click en "Productos" en sidebar
3. Click "Nuevo Producto"
4. Llena el formulario:
    - Nombre, descripción
    - Categoría
    - Precio, costo, stock
    - Sube una imagen (JPG/PNG/WEBP, <4MB)
5. Click "Crear Producto"
6. ✅ Aparece toast de éxito

### Editar un Producto

1. En listado de productos
2. Click "Editar" en un producto
3. Modifica datos
4. Click "Guardar Cambios"
5. ✅ Producto actualizado

### Eliminar un Producto

1. En listado de productos
2. Click "Eliminar" en un producto
3. Confirma en modal
4. ✅ Producto eliminado

---

## 🔧 Comandos Útiles

```bash
# Limpiar caché
php artisan optimize:clear

# Reset base de datos
php artisan migrate:fresh --seed

# Ver rutas disponibles
php artisan route:list

# Generar tipos desde TypeScript
npm run types:check

# Linter automático
composer run lint           # Fix
composer run lint:check     # Solo verificar
npm run check              # Fix
npm run check:fix          # Fix
```

---

## 🌍 Multi-Tenant Demo

**La app viene con 2 tenants pre-cargados:**

**Tenant 1: Demo Store**

- Email: `demo@example.com`
- Contraseña: `password`
- 20 productos pre-cargados

**Tenant 2: Another Store**

- Email: `another@example.com`
- Contraseña: `password`
- 10 productos pre-cargados

Cada usuario solo ve datos de su tenant (verificado automáticamente).

---

## 📂 Estructura Principal

```
minimarket/
├── app/
│   ├── Http/Controllers/ProductController.php
│   ├── Models/Product.php, Category.php, Tenant.php
│   ├── Policies/ProductPolicy.php
│   └── Services/Media/MediaService.php
├── resources/js/
│   ├── pages/Products/Index|Create|Edit.vue
│   ├── components/Button|FormField|ProductCard.vue
│   ├── layouts/AppLayout.vue
│   └── types/index.ts
├── database/
│   ├── migrations/
│   └── seeders/DatabaseSeeder.php
├── tests/
│   └── Feature/ProductTest.php
└── routes/web.php
```

---

## 🆘 Troubleshooting

### "Class not found" en tests

```bash
composer dump-autoload
php artisan test
```

### "VITE HMR" errors

```bash
rm -rf node_modules/.vite
npm run dev
```

### Database errors

```bash
php artisan migrate:fresh --seed
```

### TypeScript errors

```bash
npm run types:check
```

### CSS no se carga

```bash
npm run build
php artisan serve
```

---

## 📚 Documentación

- **[ARCHITECTURE.md](./ARCHITECTURE.md)** - Decisiones técnicas
- **[CONTRIBUTING.md](./CONTRIBUTING.md)** - Guía para desarrolladores
- **[IMPLEMENTATION_PROGRESS.md](./IMPLEMENTATION_PROGRESS.md)** - Progreso detallado
- **[PHASE_3_COMPLETE.md](./PHASE_3_COMPLETE.md)** - Fase 3 completada

---

## 🎯 Próximo Paso

Después de verificar que todo funciona:

1. Explorar el código en `resources/js/pages/Products/`
2. Ver cómo se estructura un CRUD en Vue + Inertia
3. Usar como patrón para agregar más módulos (Categorías, Clientes, etc)

---

**¿Listo?** → `npm run dev` + `composer run dev` → http://localhost:8000
