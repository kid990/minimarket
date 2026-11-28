# 50 imágenes de productos para minimarket (Perú)

Documento para generar las fotos de los productos del catálogo. La medida se
basa en la tarjeta real del catálogo (`ProductCard.vue`), que usa un contenedor
**vertical 4:5**, no cuadrado.

## Especificación de la imagen

| Campo              | Valor                                                   |
| ------------------ | ------------------------------------------------------- |
| Proporción         | **4:5 vertical**                                        |
| Generar a          | **1024 × 1280 px** (4:5)                                |
| Guardar/exportar a | **800 × 1000 px**                                       |
| Formato final      | **WEBP** (calidad 80–85)                                |
| Fondo              | Blanco puro o transparente                              |
| Producto           | Centrado, entero, ocupando ~80 % del cuadro             |
| Iluminación        | Estudio suave, sombra sutil                             |
| Ángulo             | Frontal, mismo ángulo para todos                        |
| Extras             | Sin manos, personas, texto superpuesto ni marca de agua |

La tarjeta se muestra a un máximo de **285 px** de ancho y la miniatura que usa
el catálogo/POS se guarda a **400 px** por lado. Por eso **800 × 1000 px** es
suficiente y mantiene el detalle.

## Prompt base

Copiar este bloque y reemplazar `{{PRODUCTO}}` por el asunto de cada producto:

```text
Product packshot photography of {{PRODUCTO}}, front view, entire package visible,
centered, filling about 80% of the frame, soft studio lighting, pure white
background, subtle soft shadow, realistic, high resolution, vertical 4:5
composition, no people, no hands, no extra objects, no overlaid text, no watermark.
```

## Prompt negativo

```text
blurry, low resolution, cropped, cut off, multiple products, hands, people,
cluttered background, colored background, perspective distortion, extra objects,
watermark, logo overlay, text artifacts, deformed packaging
```

## Ejemplo de prompt completo

```text
Product packshot photography of a 500 ml Inca Kola plastic bottle, yellow label
with red details, front view, entire package visible, centered, filling about 80%
of the frame, soft studio lighting, pure white background, subtle soft shadow,
realistic, high resolution, vertical 4:5 composition, no people, no hands, no
extra objects, no overlaid text, no watermark.
```

## Lista de 50 productos

| #   | Categoría          | Producto                  | Presentación | Asunto para el prompt (EN)                                           | Archivo sugerido                               |
| --- | ------------------ | ------------------------- | ------------ | -------------------------------------------------------------------- | ---------------------------------------------- |
| 1   | Bebidas            | Inca Kola                 | 500 ml       | 500 ml Inca Kola plastic bottle, yellow label with red details       | `bebidas/01-inca-kola-500ml.webp`              |
| 2   | Bebidas            | Coca-Cola                 | 500 ml       | 500 ml Coca-Cola plastic bottle, red label                           | `bebidas/02-coca-cola-500ml.webp`              |
| 3   | Bebidas            | Pepsi                     | 500 ml       | 500 ml Pepsi plastic bottle, blue and red label                      | `bebidas/03-pepsi-500ml.webp`                  |
| 4   | Bebidas            | Fanta naranja             | 500 ml       | 500 ml Fanta orange plastic bottle, orange label                     | `bebidas/04-fanta-naranja-500ml.webp`          |
| 5   | Bebidas            | Sprite                    | 500 ml       | 500 ml Sprite plastic bottle, green label                            | `bebidas/05-sprite-500ml.webp`                 |
| 6   | Bebidas            | Agua San Mateo            | 625 ml       | 625 ml San Mateo mineral water bottle, blue label                    | `bebidas/06-agua-san-mateo-625ml.webp`         |
| 7   | Bebidas            | Agua Cielo                | 600 ml       | 600 ml Cielo mineral water bottle, blue label                        | `bebidas/07-agua-cielo-600ml.webp`             |
| 8   | Bebidas            | Frugos del Valle          | 300 ml       | 300 ml Frugos del Valle juice bottle, fruit label                    | `bebidas/08-frugos-300ml.webp`                 |
| 9   | Bebidas            | Pulp                      | 300 ml       | 300 ml Pulp juice bottle, fruit label                                | `bebidas/09-pulp-300ml.webp`                   |
| 10  | Bebidas            | Gatorade                  | 500 ml       | 500 ml Gatorade sports drink bottle, blue and orange label           | `bebidas/10-gatorade-500ml.webp`               |
| 11  | Bebidas            | Cerveza Pilsen            | 650 ml       | 650 ml Pilsen beer bottle, green label                               | `bebidas/11-pilsen-650ml.webp`                 |
| 12  | Bebidas            | Cerveza Cristal           | 650 ml       | 650 ml Cristal beer bottle, blue label                               | `bebidas/12-cristal-650ml.webp`                |
| 13  | Lácteos y huevos   | Leche Gloria entera       | 400 g        | 400 g Gloria evaporated milk can, red and white label                | `lacteos/13-leche-gloria-400g.webp`            |
| 14  | Lácteos y huevos   | Leche Pura Vida           | 1 L          | 1 L Pura Vida milk carton, blue and white packaging                  | `lacteos/14-leche-pura-vida-1l.webp`           |
| 15  | Lácteos y huevos   | Yogurt Gloria fresa       | 1 L          | 1 L Gloria strawberry yogurt bottle, pink label                      | `lacteos/15-yogurt-gloria-fresa-1l.webp`       |
| 16  | Lácteos y huevos   | Yogurt Laive vainilla     | 1 L          | 1 L Laive vanilla yogurt bottle, white and blue label                | `lacteos/16-yogurt-laive-vainilla-1l.webp`     |
| 17  | Lácteos y huevos   | Queso fresco Laive        | 250 g        | 250 g Laive fresh cheese package, white and blue label               | `lacteos/17-queso-laive-250g.webp`             |
| 18  | Lácteos y huevos   | Mantequilla Gloria        | 200 g        | 200 g Gloria butter tub, yellow and red label                        | `lacteos/18-mantequilla-gloria-200g.webp`      |
| 19  | Lácteos y huevos   | Huevos San Fernando       | 12 unidades  | 12-unit San Fernando egg carton, white and red packaging             | `lacteos/19-huevos-san-fernando-12.webp`       |
| 20  | Abarrotes          | Arroz Costeño             | 1 kg         | 1 kg Costeño rice bag, red and white packaging                       | `abarrotes/20-arroz-costeno-1kg.webp`          |
| 21  | Abarrotes          | Azúcar rubia              | 1 kg         | 1 kg brown sugar bag, kraft and white packaging                      | `abarrotes/21-azucar-rubia-1kg.webp`           |
| 22  | Abarrotes          | Aceite Primor             | 1 L          | 1 L Primor vegetable oil bottle, yellow label                        | `abarrotes/22-aceite-primor-1l.webp`           |
| 23  | Abarrotes          | Fideos Don Vittorio       | 500 g        | 500 g Don Vittorio pasta bag, blue and yellow packaging              | `abarrotes/23-fideos-don-vittorio-500g.webp`   |
| 24  | Abarrotes          | Atún Florida              | 170 g        | 170 g Florida tuna can, blue label                                   | `abarrotes/24-atun-florida-170g.webp`          |
| 25  | Abarrotes          | Atún Real                 | 170 g        | 170 g Real tuna can, red and yellow label                            | `abarrotes/25-atun-real-170g.webp`             |
| 26  | Abarrotes          | Sal Emsal                 | 1 kg         | 1 kg Emsal salt bag, blue and white packaging                        | `abarrotes/26-sal-emsal-1kg.webp`              |
| 27  | Abarrotes          | Mayonesa Alacena          | 200 g        | 200 g Alacena mayonnaise doypack, yellow label                       | `abarrotes/27-mayonesa-alacena-200g.webp`      |
| 28  | Abarrotes          | Kétchup Alacena           | 200 g        | 200 g Alacena ketchup doypack, red label                             | `abarrotes/28-ketchup-alacena-200g.webp`       |
| 29  | Abarrotes          | Café Altomayo             | 50 g         | 50 g Altomayo coffee bag, brown and red packaging                    | `abarrotes/29-cafe-altomayo-50g.webp`          |
| 30  | Abarrotes          | Café Nescafé              | 50 g         | 50 g Nescafé coffee jar, red and black label                         | `abarrotes/30-cafe-nescafe-50g.webp`           |
| 31  | Abarrotes          | Pan Bimbo blanco          | 500 g        | 500 g Bimbo white bread bag, white and red packaging                 | `abarrotes/31-pan-bimbo-500g.webp`             |
| 32  | Snacks y golosinas | Galletas Soda Field       | 6 pack       | Soda Field crackers 6-pack, green and white packaging                | `snacks/32-soda-field-6pack.webp`              |
| 33  | Snacks y golosinas | Galletas Casino chocolate | Paquete      | Casino chocolate cookies pack, blue and yellow packaging             | `snacks/33-casino-chocolate.webp`              |
| 34  | Snacks y golosinas | Galletas Oreo             | 108 g        | 108 g Oreo cookies pack, blue packaging                              | `snacks/34-oreo-108g.webp`                     |
| 35  | Snacks y golosinas | Chocolate Sublime         | 30 g         | 30 g Sublime chocolate bar, blue and red wrapper                     | `snacks/35-sublime-30g.webp`                   |
| 36  | Snacks y golosinas | Chocolate Princesa        | 30 g         | 30 g Princesa chocolate bar, red and white wrapper                   | `snacks/36-princesa-30g.webp`                  |
| 37  | Snacks y golosinas | Papas Lays clásicas       | 45 g         | 45 g Lays classic potato chips bag, yellow packaging                 | `snacks/37-lays-45g.webp`                      |
| 38  | Snacks y golosinas | Papas Pringles            | 100 g        | 100 g Pringles potato crisps can, red packaging                      | `snacks/38-pringles-100g.webp`                 |
| 39  | Snacks y golosinas | Maní Karinto              | 100 g        | 100 g Karinto peanuts bag, yellow and red packaging                  | `snacks/39-mani-karinto-100g.webp`             |
| 40  | Snacks y golosinas | Chizitos Cheetos          | 45 g         | 45 g Cheetos cheese snacks bag, orange packaging                     | `snacks/40-cheetos-45g.webp`                   |
| 41  | Limpieza           | Detergente Bolívar        | 1 kg         | 1 kg Bolívar detergent bag, blue and white packaging                 | `limpieza/41-detergente-bolivar-1kg.webp`      |
| 42  | Limpieza           | Lejía Clorox              | 1 L          | 1 L Clorox bleach bottle, yellow label                               | `limpieza/42-lejia-clorox-1l.webp`             |
| 43  | Limpieza           | Papel higiénico Elite     | 4 rollos     | Elite toilet paper 4-roll pack, white and blue packaging             | `limpieza/43-papel-elite-4.webp`               |
| 44  | Higiene            | Shampoo Head & Shoulders  | 400 ml       | 400 ml Head & Shoulders shampoo bottle, white and blue label         | `higiene/44-head-shoulders-400ml.webp`         |
| 45  | Higiene            | Jabón Dove                | 90 g         | 90 g Dove soap bar, white and blue packaging                         | `higiene/45-jabon-dove-90g.webp`               |
| 46  | Higiene            | Pasta dental Colgate      | 90 g         | 90 g Colgate toothpaste tube, red and white packaging                | `higiene/46-colgate-90g.webp`                  |
| 47  | Higiene            | Desodorante Rexona        | 150 ml       | 150 ml Rexona deodorant spray, blue and white can                    | `higiene/47-rexona-150ml.webp`                 |
| 48  | Hogar              | Pilas Duracell AA         | 2 unidades   | Duracell AA batteries 2-pack, copper and black packaging             | `hogar/48-duracell-aa-2.webp`                  |
| 49  | Embutidos          | Jamonada San Fernando     | 250 g        | 250 g San Fernando ham spread package, pink and white packaging      | `embutidos/49-jamonada-san-fernando-250g.webp` |
| 50  | Embutidos          | Hot dog San Fernando      | 250 g        | 250 g San Fernando hot dog sausages package, red and white packaging | `embutidos/50-hot-dog-san-fernando-250g.webp`  |

## Checklist antes de subir

- La imagen es **4:5 vertical** y el producto se ve completo.
- Fondo blanco o transparente, sin objetos extra.
- El producto ocupa ~80 % del cuadro y está centrado.
- No hay manos, personas ni marcas de agua.
- La etiqueta se ve legible; si la IA deformó el texto, corregirlo o usar una
  etiqueta genérica con los colores reales.
- Exportar en **WEBP** a **800 × 1000 px** y menos de **4 MB**.
- Subir desde **Productos → Nuevo/Editar producto**.

> Las marcas se usan solo como referencia del producto real. Si necesitas evitar
> problemas de marca o la IA no reproduce bien la etiqueta, usa un empaque
> genérico con los mismos colores y forma, sin texto inventado.
