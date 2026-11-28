# Guía de lógica del sistema — Minimarket SaaS

Documento funcional y técnico de la lógica actual: ventas, pagos, código de barras, inventario, compras, devoluciones, caja/arqueo, Nubefact y consulta DNI/RUC.

> Última actualización: 27/11/2026

---

## 1. Resumen general

- Aplicación **Laravel 13 + Inertia + Vue 3 + Tailwind**.
- SaaS **multi-tienda**: cada tienda tiene sus propios productos, ventas, caja e inventario.
- Roles:
    - `superadmin`: gestiona tiendas/plataforma.
    - `admin`: catálogo, compras, inventario, reportes, usuarios, clientes.
    - `cajero`: POS, ventas, devoluciones y caja.

### Flujo general

```mermaid
flowchart LR
    A[Producto] --> B[Compra recibida]
    B --> C[Stock actual]
    C --> D[Venta POS]
    D --> E[Caja / arqueo]
    D --> F[Comprobante Nubefact]
    D --> G[Salida de inventario]
    H[Devolución] --> C
    I[Entrada manual] --> C
    J[Salida manual] --> C
```

---

## 2. Autenticación y tiendas

- Login/registro, verificación, recuperación, passkeys y 2FA con **Laravel Fortify**.
- Una **tienda** es el negocio (minimarket). Antes se llamaba `tenant`.
- Todas las tablas de negocio tienen `tienda_id`.
- El modelo `Tienda` se expone al frontend como `tenant` en los props de autenticación.
- Las rutas del **starter kit** se mantienen:
    - `/dashboard`
    - `/settings/profile`
    - `/settings/security`
    - `/settings/password`
    - `/settings/appearance`

### Tienda actual

- Ruta: `/mi-tienda`
- El admin puede editar nombre, email, teléfono y dirección de su tienda.

---

## 3. Clientes automáticos

Los clientes **no se registran a mano**. Se crean automáticamente desde la venta.

### Reglas

- **Sin DNI/RUC** → se usa el cliente genérico **“Consumidor final”**.
- **Con DNI (8 dígitos)** → busca por `numero_documento`; si no existe, crea con el nombre consultado.
- **Con RUC (11 dígitos)** → busca por `numero_documento`; si no existe, crea con razón social y dirección.
- **Factura** → exige RUC de 11 dígitos y razón social.
- **Boleta** → DNI opcional; si el total es mayor o igual a **S/ 700**, se exige documento.
- El cliente genérico no aparece en el listado de Clientes.

### Consulta DNI/RUC (apisperu)

- Endpoint interno: `POST /documento/consultar`
- Valida 8 u 11 dígitos.
- Límite: 20 consultas por minuto por usuario.
- Caché: 24 horas por documento.
- Proveedor: apisperu (`https://dniruc.apisperu.com/api/v1`).
    - DNI → nombres y apellidos (RENIEC).
    - RUC → razón social, dirección, estado y condición (SUNAT).
- Si el RUC no está **ACTIVO/HABIDO**, se bloquea la factura.

### Variables de entorno

```env
RENIEC_API_URL=https://dniruc.apisperu.com/api/v1
RENIEC_API_TOKEN=TU_TOKEN
RENIEC_API_TIMEOUT=10
```

### Flujo

```mermaid
sequenceDiagram
    participant C as Cajero
    participant P as POS
    participant B as Backend
    participant A as apisperu
    C->>P: Escribe DNI/RUC
    P->>B: POST /documento/consultar
    B->>A: GET /dni/{n} o /ruc/{n}
    A-->>B: Datos del documento
    B-->>P: Nombre, dirección, estado
    P->>P: Muestra datos y los usa en la venta
```

---

## 4. Productos y código de barras

### Campos principales

`nombre`, `descripcion`, `sku`, `codigo_barras`, `precio`, `costo`, `stock`, `stock_minimo`, `ruta_imagen`, `ruta_miniatura`, `activo`.

### Reglas

- **Un código de barras por producto/presentación**.
- El código es único **por tienda**.
- Se usa el **EAN/UPC impreso en el producto** o un **código interno** si no tiene.
- El stock del producto es **solo lectura** en la edición.
- Al crear un producto con stock inicial, se registra una **entrada manual** en el kardex.
- Los cambios posteriores de stock se hacen desde **Inventario** o **Compras**.

### Escaneo

- En el POS hay un campo **“Escanear código”** con autofocus.
- Atajo: **F2** para volver al campo.
- Busca por `codigo_barras` y, si no, por `sku`.
- Si existe y hay stock, agrega 1 al carrito.
- Si se escanea el mismo producto, aumenta la cantidad.
- Limpia el campo y vuelve a enfocar para el siguiente escaneo.
- Si no se encuentra, muestra aviso y coloca el código en el buscador.

```mermaid
sequenceDiagram
    participant L as Lector (HID)
    participant P as POS
    participant D as Productos
    L->>P: Código + Enter
    P->>D: Buscar codigo_barras / sku
    D-->>P: Producto
    P->>P: Agregar al carrito
    P->>P: Limpiar y enfocar
```

> El lector no requiere librería: funciona como teclado USB/Bluetooth y debe enviar **Enter** al final.

---

## 5. Compras

### Registro

- Se registra proveedor, número de orden, fechas, estado y **items**.
- Cada item tiene: producto, cantidad, costo unitario y cantidad recibida.
- Totales: subtotal + IGV 18%.

### Recepción

- Si la compra se guarda como **Recibida** y no fue procesada:
    - Suma stock por cada item.
    - Crea un movimiento `entrada_compra`.
    - Actualiza el costo con **promedio ponderado**.
    - Marca `inventario_procesado = true`.
- Una compra ya recibida **no vuelve a sumar stock** y sus items quedan bloqueados.

### Escaneo en compras

- Se escanea o busca el producto **una vez**.
- Luego se escribe la cantidad y el costo.
- No se escanea unidad por unidad.

```mermaid
flowchart TD
    A[Compra] --> B[Items: producto, cantidad, costo]
    B --> C{Estado recibido}
    C -- Sí --> D[Stock + cantidad]
    D --> E[Movimiento entrada_compra]
    D --> F[Costo promedio]
    C -- No --> G[Sin movimiento de stock]
```

---

## 6. Ventas y POS

### POS

- Ruta: `/punto-de-venta`
- El catálogo ocupa todo el ancho.
- Botón flotante: **Carrito (N) — total**.
- Carrito flotante con items, cantidades, cliente, comprobante, pago y totales.
- El POS **exige una caja abierta**.

### Pago

Métodos permitidos, uno por venta:

- **Efectivo**
- **Yape**
- **Plin**
- **Tarjeta**

Reglas:

- **Efectivo**: se ingresa monto recibido; el sistema calcula **vuelto**.
- **Yape/Plin/Tarjeta**: pago exacto; el sistema registra `monto_pagado = total` y vuelto 0.
- El monto en efectivo no puede ser menor al total.

### Stock

- Al confirmar una venta pagada se crea un movimiento `salida_venta`.
- Al anular una venta se repone el stock.

### Comprobantes

- **Boleta** o **Factura** vía Nubefact.
- También se puede vender **sin comprobante**.
- Factura: RUC + razón social.
- Boleta: documento opcional.

```mermaid
flowchart TD
    A[Agregar productos] --> B[Elegir comprobante]
    B --> C[DNI/RUC opcional]
    C --> D[Elegir método de pago]
    D --> E{¿Efectivo?}
    E -- Sí --> F[Monto recibido + vuelto]
    E -- No --> G[Pago exacto]
    F --> H[Finalizar venta]
    G --> H
    H --> I[Venta pagada]
    I --> J[Stock -]
    I --> K[Nubefact si aplica]
```

---

## 7. Devoluciones

- Ruta: `/devoluciones`
- Se selecciona una venta y los productos a devolver.
- Campos:
    - Fecha.
    - Motivo.
    - **Método de reembolso**: efectivo, Yape, Plin o Tarjeta.
    - **Reingresa stock**: sí/no (por defecto sí).
- Si reingresa stock, crea movimiento `entrada_devolucion`.
- Si el reembolso es **efectivo**, se descuenta del efectivo esperado en el arqueo de la caja asociada a la venta.
- No se puede devolver más de lo vendido ni más de lo pendiente.

---

## 8. Inventario y kardex

- Ruta: `/inventario` (solo admin).
- Muestra movimientos y kardex por producto.
- Permite registrar **entrada manual** y **salida manual/ajuste**.

### Tipos de movimiento

| Tipo                 | Dirección | Origen                          |
| -------------------- | --------- | ------------------------------- |
| `entrada_compra`     | entrada   | Compra recibida                 |
| `entrada_devolucion` | entrada   | Devolución de cliente           |
| `entrada_manual`     | entrada   | Stock inicial, conteo, donación |
| `salida_venta`       | salida    | Venta POS o manual pagada       |
| `salida_manual`      | salida    | Merma, pérdida, ajuste          |
| `entrada_anulacion`  | entrada   | Anulación de venta              |

Cada movimiento guarda:

- Producto, tienda, tipo y dirección.
- Cantidad.
- Costo unitario (cuando aplica).
- Referencia (venta, compra, devolución).
- Motivo y notas.
- Usuario y fecha.

```mermaid
flowchart LR
    A[Compra recibida] --> K[Kardex]
    B[Devolución] --> K
    C[Entrada manual] --> K
    D[Venta] --> K
    E[Salida manual] --> K
    F[Anulación] --> K
    K --> S[Stock actual]
```

---

## 9. Caja y arqueo

- Ruta: `/caja`
- Una **caja abierta por tienda**.
- El POS exige caja abierta para vender.

### Apertura

- Se registra el **efectivo inicial**.
- Queda ligada al usuario que abre.

### Cierre

- Se calcula el **efectivo esperado**:

```
efectivo esperado = monto inicial
                  + ventas en efectivo
                  - devoluciones en efectivo
```

- Se ingresa el **efectivo contado**.
- Diferencia:

```
diferencia = efectivo contado - efectivo esperado
```

- Diferencia positiva = sobrante.
- Diferencia negativa = faltante.

Yape, Plin y Tarjeta se muestran aparte y **no suman al efectivo físico**.

### Historial

- Se guardan cierres con inicial, esperado, contado, diferencia y fechas.

```mermaid
flowchart TD
    A[Abrir caja: efectivo inicial] --> B[Ventas del turno]
    B --> C[Cierre: calcular esperado]
    C --> D[Ingresar efectivo contado]
    D --> E[Diferencia = contado - esperado]
    E --> F[Guardar cierre]
```

---

## 10. Reportes

- Ruta: `/reportes`
- KPIs del periodo: total vendido, cantidad de ventas, ticket promedio, impuestos.
- Serie diaria.
- Productos más vendidos.
- **Ventas por método de pago**.
- Ventas del periodo.
- Exportación CSV: `/reportes/export`.

---

## 11. Nubefact / SUNAT

### Configuración

```env
NUBEFACT_ENABLED=true
NUBEFACT_RUTA=https://api.nubefact.com/api/v1/TU_RUTA
NUBEFACT_TOKEN=TU_TOKEN
NUBEFACT_SERIE_FACTURA=F001
NUBEFACT_SERIE_BOLETA=B001
NUBEFACT_IGV_PERCENTAGE=18
NUBEFACT_BOLETA_DOCUMENT_FROM=700
NUBEFACT_SEND_TO_CUSTOMER=false
NUBEFACT_TIMEOUT=30
```

### Reglas

- **Factura** = tipo 1, serie `F001`.
- **Boleta** = tipo 2, serie `B001`.
- Ventas sin documento usan `cliente_tipo_de_documento = "-"` y `cliente_numero_de_documento = "-"`.
- El precio del producto **incluye IGV**.
- Nubefact recibe:
    - `precio_unitario` con IGV.
    - `valor_unitario` sin IGV.
    - Totales calculados desde las líneas.
- Respuesta guardada:
    - Estado (`pending`, `accepted`, `rejected`, `error`).
    - Código y descripción SUNAT.
    - Hash.
    - Enlaces PDF, XML y CDR.
- Se puede reintentar la emisión desde el detalle de la venta.

### Servicios

- `App\Services\Nubefact\NubefactClient`
- `App\Services\Nubefact\NubefactService`
- `App\Services\Nubefact\NubefactException`

---

## 12. Base de datos

### Tablas principales

| Tabla                    | Descripción                             |
| ------------------------ | --------------------------------------- |
| `tiendas`                | Negocios/minimarkets                    |
| `users`                  | Usuarios + `tienda_id`, `rol`           |
| `categorias`             | Categorías por tienda                   |
| `productos`              | Catálogo, stock, barcode                |
| `clientes`               | Clientes automáticos y consumidor final |
| `proveedores`            | Proveedores                             |
| `compras`                | Órdenes de compra                       |
| `detalle_compras`        | Items de compra                         |
| `ventas`                 | Ventas/comprobantes                     |
| `detalle_ventas`         | Items de venta                          |
| `devoluciones`           | Devoluciones                            |
| `detalle_devoluciones`   | Items devueltos                         |
| `sesiones_caja`          | Aperturas/cierres de caja               |
| `movimientos_inventario` | Kardex                                  |

### Columnas clave

- `ventas`: `metodo_pago`, `sesion_caja_id`, `vuelto`, `estado`, `origen`, `tipo_comprobante`, `serie`, `numero`, campos SUNAT, `fecha_emision`, `subtotal`, `igv`, `total`, `monto_pagado`.
- `productos`: `codigo_barras`, `stock`, `stock_minimo`, `precio`, `costo`.
- `devoluciones`: `metodo_reembolso`, `reingresa_stock`.
- `compras`: `inventario_procesado`.
- `sesiones_caja`: `monto_inicial`, `monto_esperado_efectivo`, `monto_contado`, `diferencia`.
- `movimientos_inventario`: `tipo`, `direccion`, `cantidad`, `costo_unitario`, `referencia_tipo`, `referencia_id`.

```mermaid
erDiagram
    TIENDAS ||--o{ USERS : tiene
    TIENDAS ||--o{ PRODUCTOS : tiene
    TIENDAS ||--o{ CLIENTES : tiene
    TIENDAS ||--o{ VENTAS : tiene
    TIENDAS ||--o{ COMPRAS : tiene
    TIENDAS ||--o{ SESIONES_CAJA : tiene
    CATEGORIAS ||--o{ PRODUCTOS : agrupa
    PRODUCTOS ||--o{ DETALLE_VENTAS : aparece
    VENTAS ||--o{ DETALLE_VENTAS : contiene
    COMPRAS ||--o{ DETALLE_COMPRAS : contiene
    PRODUCTOS ||--o{ DETALLE_COMPRAS : aparece
    VENTAS ||--o{ DEVOLUCIONES : genera
    DEVOLUCIONES ||--o{ DETALLE_DEVOLUCIONES : contiene
    PRODUCTOS ||--o{ MOVIMIENTOS_INVENTARIO : registra
    VENTAS ||--o{ MOVIMIENTOS_INVENTARIO : referencia
    COMPRAS ||--o{ MOVIMIENTOS_INVENTARIO : referencia
```

---

## 13. Rutas principales

| Ruta                   | Nombre                | Acceso          |
| ---------------------- | --------------------- | --------------- |
| `/punto-de-venta`      | `punto-venta.index`   | Admin/Cajero    |
| `/caja`                | `caja.index`          | Admin/Cajero    |
| `/ventas`              | `ventas.index`        | Admin/Cajero    |
| `/devoluciones`        | `devoluciones.index`  | Admin/Cajero    |
| `/clientes`            | `clientes.index`      | Solo admin      |
| `/productos`           | `productos.index`     | Solo admin      |
| `/compras`             | `compras.index`       | Solo admin      |
| `/inventario`          | `inventario.index`    | Solo admin      |
| `/categorias`          | `categorias.index`    | Solo admin      |
| `/proveedores`         | `proveedores.index`   | Solo admin      |
| `/reportes`            | `reportes.index`      | Solo admin      |
| `/usuarios`            | `usuarios.index`      | Solo admin      |
| `/tiendas`             | `tiendas.index`       | Solo superadmin |
| `/mi-tienda`           | `mi-tienda.edit`      | Admin           |
| `/documento/consultar` | `documento.consultar` | Admin/Cajero    |

---

## 14. Flujos paso a paso

### Vender en el POS

1. Abrir caja en `/caja` con el efectivo inicial.
2. Entrar a `/punto-de-venta`.
3. Escanear el código de barras o buscar el producto.
4. Revisar el carrito flotante.
5. Elegir comprobante: boleta, factura o sin comprobante.
6. Opcional: ingresar DNI/RUC; se consultan y muestran los datos.
7. Elegir método de pago.
8. Si es efectivo, ingresar monto recibido y verificar vuelto.
9. Finalizar venta.
10. Al terminar el turno, cerrar caja y contar el efectivo.

### Registrar una compra

1. Entrar a `/compras` → Nueva compra.
2. Elegir proveedor y datos de la orden.
3. Escanear o seleccionar productos; ingresar cantidad y costo.
4. Guardar como **recibida** si la mercadería llegó.
5. El stock se suma y queda el movimiento `entrada_compra`.
6. Si estaba pendiente, al marcarla recibida después también suma stock.

### Devolución

1. Entrar a `/devoluciones` → Nueva devolución.
2. Seleccionar venta.
3. Indicar cantidades a devolver.
4. Elegir motivo, método de reembolso y si reingresa stock.
5. Confirmar.

### Ajuste de inventario

1. Entrar a `/inventario`.
2. Elegir producto.
3. Seleccionar Entrada o Salida.
4. Indicar cantidad y motivo.
5. Registrar.

### Asociar código de barras

1. Editar el producto.
2. En “Código de barras”, escanear el EAN/UPC del producto.
3. Guardar.

---

## 15. Mantenimiento y pruebas

### Base de datos

```bash
php artisan migrate:fresh --seed
```

> Esto borra y recrea la base con datos demo.

### Pruebas

```bash
php artisan test
```

### Frontend

```bash
npm run build
```

### Estilo PHP

```bash
vendor/bin/pint
```

### Usuarios demo

| Email                        | Rol        | Contraseña |
| ---------------------------- | ---------- | ---------- |
| `superadmin@minimarket.test` | superadmin | `password` |
| `admin@minimarket.test`      | admin      | `password` |
| `cajero@minimarket.test`     | cajero     | `password` |
| `demo@example.com`           | admin      | `password` |
| `another@example.com`        | admin      | `password` |

---

## 16. Preguntas frecuentes / errores

### “Abre la caja antes de registrar ventas”

El POS exige una caja abierta. Ve a `/caja`, registra el efectivo inicial y vuelve al POS.

### “Producto no encontrado” al escanear

- El producto no tiene ese `codigo_barras` o `sku`.
- El producto no existe o está inactivo.
- El lector no está enviando Enter.
- Edita el producto y asocia el código correcto.

### “El RUC no está ACTIVO/HABIDO”

La consulta a SUNAT indica que el RUC no está habido. No se puede emitir factura; se puede emitir boleta o corregir el RUC.

### “Nubefact no está configurado”

Revisa `NUBEFACT_RUTA` y `NUBEFACT_TOKEN` en `.env`, luego ejecuta:

```bash
php artisan config:clear
```

### El stock no cambia al editar el producto

Es correcto. El stock es solo lectura en el producto. Se modifica desde **Inventario**, **Compras recibidas**, **Ventas** o **Devoluciones**.

### La venta quedó rechazada por SUNAT

Revisa el detalle de la venta: mensaje, código SUNAT y enlaces. Corrige el dato y usa **Emitir comprobante** para reintentar.

### “Serie No puedes emitir comprobantes con esta serie” / “BAJA DE OFICIO”

Este error lo devuelve **Nubefact**, no la aplicación. Significa que el **RUC del emisor** configurado en la cuenta Nubefact está **BAJA DE OFICIO** en SUNAT (no habilitado para emitir) y/o que la **serie** (`B001` para boleta, `F001` para factura) no está creada/habilitada en Nubefact.

Nubefact suele traer por defecto las series **`FFF1`** (facturas) y **`BBB1`** (boletas). Si la app envía `B001`/`F001` y no las creaste, aparecerá este error. Puedes crear `B001`/`F001` en **Configuración → Locales y series** o usar las series por defecto cambiando `NUBEFACT_SERIE_BOLETA` y `NUBEFACT_SERIE_FACTURA` en `.env`.

Pasos para corregirlo:

1. Entrar al panel de Nubefact → **Configuración principal** y verificar el RUC y la razón social del emisor.
2. Si el RUC está **BAJA DE OFICIO**, regularizarlo/rehabilitarlo en SUNAT o usar un RUC válido.
3. En Nubefact → **Configuración → Locales y series**, revisar las series disponibles y crear/habilitar las que uses (`B001`/`F001` o `BBB1`/`FFF1`).
4. Si usas las series por defecto, agregar en `.env`:
    ```env
    NUBEFACT_SERIE_BOLETA=BBB1
    NUBEFACT_SERIE_FACTURA=FFF1
    ```
5. Ejecutar `php artisan config:clear` si se cambiaron variables en `.env`.
6. Volver a la venta y usar **Emitir comprobante** para reintentar.

Las ventas ya creadas conservan la serie con la que nacieron. Si cambias de serie en `.env`, las ventas nuevas usan la nueva; para una venta fallida con la serie anterior, crea una nueva venta o actualiza su serie antes de reintentar.

La venta queda guardada con estado `error`; no se pierde y se puede reintentar cuando la cuenta esté habilitada.

### "Este documento ya existe en NubeFacT"

Significa que el comprobante **ya fue generado** en Nubefact (normalmente por un intento anterior) y que no debes volver a emitirlo con la misma serie y número. La aplicación conserva o recupera los enlaces PDF/XML existentes y marca la venta como **Generado en Nubefact**, sin mostrarla como error.

En modo prueba/demo el PDF puede decir **"sin valor legal"**; eso lo define Nubefact, no la aplicación. Para obtener un comprobante válido ante SUNAT hay que usar las credenciales de producción y un RUC/serie habilitados.

---

## 17. Seguridad

- Los tokens de Nubefact y apisperu van solo en `.env`; nunca en el código ni en el frontend.
- No subir `.env` al repositorio.
- Si un token se expone, regenerarlo en el proveedor.
- La consulta DNI/RUC se hace desde el backend con caché y límite de consultas.
- Las contraseñas se almacenan con hash.
- Las políticas y el scope por tienda impiden ver datos de otra tienda.
