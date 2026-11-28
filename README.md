# minimarket

SaaS multi-tienda para la gestión de minimarkets en Perú: punto de venta, ventas,
clientes, productos, compras, inventario/kardex, devoluciones, caja por cajero,
reportes y comprobantes electrónicos con Nubefact.

## Stack

- Laravel 13 + PHP 8.4
- Inertia v3 + Vue 3 + TypeScript
- Tailwind CSS 4
- MySQL
- Nubefact para boletas/facturas electrónicas
- RENIEC/SUNAT vía apisperu para consulta de DNI/RUC

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate

# Configurar la base de datos en .env
php artisan migrate --seed
php artisan storage:link

npm install
npm run build
php artisan serve
```

## Usuarios de demo

| Rol        | Email                        | Contraseña |
| ---------- | ---------------------------- | ---------- |
| Superadmin | `superadmin@minimarket.test` | `password` |
| Admin      | `admin@minimarket.test`      | `password` |
| Cajero     | `cajero@minimarket.test`     | `password` |

## Documentación

- [Guía de lógica del sistema](docs/GUIA_LOGICA_SISTEMA.md)
- [Imágenes de productos](docs/IMAGENES_DE_PRODUCTOS.md)
- [Prompts para 50 imágenes de productos](docs/PROMPTS_IMAGENES_50_PRODUCTOS.md)
- [Arquitectura](ARCHITECTURE.md)
- [Contribución](CONTRIBUTING.md)
