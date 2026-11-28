# Imágenes de productos

Todas las tarjetas del catálogo usan el mismo cuadro de imagen, por eso las fotos
deben subirse con una proporción uniforme. Si se suben imágenes de tamaños muy
distintos, se verán más pequeñas o con más espacio en blanco dentro de la tarjeta.

## Especificación recomendada

| Campo                             | Valor                                        |
| --------------------------------- | -------------------------------------------- |
| Proporción                        | **4:5 (vertical, más alta que ancha)**       |
| Tamaño recomendado                | **800 × 1000 px**                            |
| Mínimo aceptado por la validación | 200 × 200 px                                 |
| Máximo aceptado                   | 4000 × 4000 px                               |
| Peso máximo                       | 4 MB                                         |
| Formato recomendado               | **WEBP** (también se aceptan JPG y PNG)      |
| Fondo                             | Blanco o transparente                        |
| Composición                       | Producto centrado, ocupando ~80 % del cuadro |

Las imágenes se aceptan desde **Productos → Nuevo producto / Editar producto**.

## Cómo se muestran

- La tarjeta (`resources/js/components/ProductCard.vue`) mide como máximo
  **285 px** de ancho y reserva un contenedor **vertical 4:5** para todas las
  fotos, así que todas las tarjetas tienen el mismo tamaño independientemente de
  la imagen.
- El nombre del producto reserva espacio para **3 líneas**, de modo que los
  precios queden alineados aunque el nombre sea corto.
- La foto se muestra con `object-contain`: nunca se recorta, pero si la imagen no
  es 4:5 puede quedar espacio en blanco a los lados.
- El catálogo usa una rejilla uniforme de 2 columnas en móvil y hasta 4 en
  escritorio.

## Miniaturas

Al subir una imagen, `App\Services\Media\MediaService` guarda:

1. La imagen original en `storage/app/public/products/tenant_{id}/`.
2. Una miniatura de máximo **400 px** por lado (generada con GD), que es la que
   se usa en el catálogo y en el POS.

Los archivos se sirven desde `/storage/...`, por lo que debe existir el enlace
`public/storage` (`php artisan storage:link`).

El disco de almacenamiento se configura con `MEDIA_DISK` (por defecto `public`).
