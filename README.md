# Imperio Comercial · Catálogo v3

Rama `main`: catálogo rehecho desde cero (versión definitiva). Un solo producto con foto, categoría y financiación
automática (contado, plan semanal, plan mensual y tarjeta), que se ve en el catálogo y en la lista de precios.

## Stack

PHP 8.2+ sin frameworks · MySQL 8 · HTML/CSS/JS sin dependencias.

## Instalar en local (WAMP)

1. La carpeta va en `C:\wamp64\www\cat3` (rama `main`).
2. Copiar `config/config.example.php` como `config/config.php` y completar la conexión.
   Para WAMP: `base_path` = `/cat3`, `url` = `http://localhost/cat3`.
3. Abrir `http://localhost/cat3/instalar`: crea la base `catalogo_v3`, las tablas y el primer administrador.
   Esa pantalla deja de funcionar apenas existe un usuario.
4. Entrar en `http://localhost/cat3/admin`.

Requiere `mod_rewrite` activo en Apache (WAMP: ícono → Apache → Apache modules → rewrite_module).

## Base de datos

Cada etapa agrega un archivo en `database/migrations/` (`001_…`, `002_…`). Nunca se edita uno ya aplicado.
Cuando hay migraciones nuevas, el panel muestra el aviso **Aplicar ahora**. También se pueden aplicar por consola:

```
php bin/migrar.php
```

## Estructura

```
app/
  Controllers/   Admin/ y Publico/
  Core/          Router, Vista, Db, Auth, Csrf, Migrador, helpers
  Models/        acceso a datos
  Services/      Historial (y el motor de financiación desde la etapa 3)
  Views/         plantillas
  rutas.php      todas las URLs
config/          config.php (no se sube) y config.example.php
database/        migraciones
public/          único directorio servido: index.php, assets/, uploads/
bin/             scripts de consola
```

## Precios

Fórmulas en `app/Services/Financiacion.php` (espejadas en `public/assets/js/financiacion.js` para el cálculo en vivo):

- Contado = costo × multiplicador contado
- Plan semanal / mensual = costo × multiplicador base × (1 + % del plan) ÷ cantidad de cuotas
- Tarjeta = contado × (1 + recargo de lista) × coeficiente ÷ cuotas
- Todo se redondea para arriba (a $1.000 las cuotas en efectivo, a $100 las de tarjeta; configurable).

Cualquier cuota se puede fijar a mano (solo administradores): queda marcada y no cambia aunque cambien el costo o los parámetros.

### Ocultar financiaciones por producto
Al editar un producto, cada plan tiene un tilde **Mostrar en el sitio**. Si se destilda, ese producto no ofrece ese plan
(ni en su ficha, ni en la lista pública, ni en el texto de WhatsApp, ni en «desde»). El plan sigue existiendo para los demás
productos. En el panel (lista de precios) los planes ocultos se ven tachados. Requiere la migración 004.

## Fotos

Hasta 4 por producto; la primera es la principal (la que se comparte). El navegador las achica antes de subirlas
y el servidor guarda dos JPG: hasta 1600 px y una miniatura de 480 px. Requiere la extensión `gd` de PHP.

## Roles

- **Administrador:** todo, incluidos costos, parámetros financieros, usuarios e historial.
- **Cargador:** productos y fotos; no ve parámetros, márgenes ni usuarios.

Todo cambio (usuarios ahora; precios desde la etapa 3) queda en **Historial** con usuario, fecha, valor anterior y nuevo.

## Aviso automático de costos distintos a DPtuc

Una vez por día se comparan los costos del catálogo con el costo con impuestos de DPtuc (misma lógica que la pantalla
**Comparar con DPtuc**) y el **Panel** muestra a los administradores un cartel con los productos cuyo costo difiere,
con link a la comparación. No manda mails. Si DPtuc no responde, o su sincronización con Odoo falló, el cartel lo avisa.
También hay un botón **Revisar ahora** en el panel. Requiere la migración 005 y la sección `dptuc` de `config.php`.

Programar en el cron del VPS, después de la sincronización diaria de DPtuc (que corre a las 6:00):

```
30 6 * * *  php /ruta/al/catalogo/bin/revisar_dptuc.php >> /ruta/al/catalogo/revisar_dptuc.log 2>&1
```

En cPanel: **Cron Jobs** → «Once Per Day», cambiar la hora a 6:30 y pegar el comando (con la ruta de PHP 8.2 del hosting,
por ejemplo `/usr/local/bin/php`). Se guardan las últimas 90 revisiones en la tabla `dptuc_revisiones`.

## Etapas

1. Preparación (carpeta, rama, base) ✔
2. Núcleo: rutas, login, roles, usuarios, historial ✔
3. Categorías, parámetros financieros y productos ✔
4. Lista de precios del admin ✔
5. Diseño nuevo: elegida la propuesta **A · Azul Imperio** ✔
6. Sitio público (inicio, categorías, búsqueda, ficha, lista de precios) ✔
7. Compartir por WhatsApp con foto: ya incluido en la etapa 6; falta probarlo en celulares reales
8. Salida a producción y redirecciones de links viejos

## Sitio público (etapa 6)

| URL | Qué muestra |
|---|---|
| `/` | Inicio: destacados y una fila por categoría |
| `/categoria/{slug}` | Productos de una categoría (con chips de subcategorías) |
| `/producto/{slug}` | Ficha: fotos, stock, contado y **todos** los planes |
| `/buscar?q=…` | Búsqueda por nombre, código o categoría |
| `/lista` | Lista de precios por categoría, con miniaturas, filtro y compartir |

- Se ve lo que está en stock **y** lo que está marcado sin stock (con su cartel, al final). Lo que está en la papelera o en una categoría oculta no aparece.
- **Compartir con foto**: Android envía la foto con el texto de todos los planes; iPhone envía la foto y copia el texto para pegarlo; en PC abre WhatsApp Web con el texto y el link. Nunca lleva un número del negocio: quien comparte elige su contacto o estado.
- **Píxeles** de Google (`GT-5D9RBG98`) y Meta (`879681947898171`): se cargan solo cuando `debug` está en `false`, o con `'analytics' => true` en `config/config.php`.
- Estilos en `public/assets/css/sitio.css`, comportamiento en `public/assets/js/sitio.js`, vistas en `app/Views/publico/`.

## Comparar con DPtuc

**Admin › Comparar con DPtuc** (`/admin/dptuc`, solo administradores) cruza el **código** de cada producto con el código (sku)
de la lista de DPtuc y compara el costo del catálogo con el **costo con impuestos** de DPtuc.

- El cruce ignora espacios y mayúsculas (`ab 100` = `AB100`). Los productos sin código no se comparan.
- Estados: costo distinto, coincide (dentro de la tolerancia), sin coincidencia en DPtuc, código repetido en el catálogo
  y código repetido en DPtuc. Se filtra con `?estado=distinto` (o cualquiera de los otros) y `?q=texto`.
- Tildando productos y apretando **Usar costo de DPtuc** se pasa el costo al catálogo. El servidor vuelve a consultar DPtuc
  antes de guardar y cada cambio queda en **Historial** como «Costo (desde DPtuc)». Los productos con código repetido en DPtuc
  o sin coincidencia no se pueden actualizar.
- Configuración en `config/config.php`, sección `dptuc` (ver `config.example.php`): `url` del endpoint `/api/costos/` de DPtuc,
  `clave` (la misma que `COSTOS_API_KEY` en el servidor de DPtuc), `timeout` y `tolerancia` (en %).
- La lógica está en `App\Services\Dptuc` (descarga) y `App\Services\ComparadorDptuc::comparar()` (cruce), sin dependencias de
  la vista, para poder usarla también desde scripts de `bin/`.
