# dm-ir-diego-castro: prueba técnica Magento 2

Tienda Magento Open Source **2.4.9** (`ddev magento --version` → `Magento CLI 2.4.9`) con sample data, en un entorno local DDEV. Incluye tres módulos propios (`Vendor_HelloWorld`, `Vendor_ProductDescription`, `Vendor_CustomTheme`) y un tema hijo de Luma (`Vendor/customtheme`).

## Requisitos

- **Docker** (probado con Docker 29.10.1).
- **DDEV** v1.25.6 (`ddev --version`).
- **Claves de acceso de Magento Marketplace** (public key y private key) para que composer descargue los paquetes de `repo.magento.com`. Se generan en Commerce Marketplace, en la sección *Access Keys*.

El resto del entorno lo define `.ddev/config.yaml` y no hay que instalarlo aparte: PHP 8.4, nginx-fpm, MariaDB 12.3, Composer 2, Node.js 24 y OpenSearch 3.8.0. OpenSearch viene del add-on `ddev/ddev-opensearch`, que ya está versionado en `.ddev/`.

## Instalación con DDEV

> **Importante:** el nombre del proyecto DDEV está fijado en `.ddev/config.yaml` (`name: dm-ir-diego-castro`) y no debe cambiarse. La base URL guardada en el dump es `https://dm-ir-diego-castro.ddev.site/`; con otro nombre, Magento redirigiría a una URL que no existe. El nombre de la carpeta donde se clona no importa.

### Opción A (recomendada): con el dump de base de datos

El dump (`dm-ir-diego-castro.sql.gz`) se envía por correo. Incluye todo lo de la opción B y además la configuración hecha en el admin (ver [Sección 3](#sección-3-configuración-en-el-admin)).

1. **Clonar el repositorio y arrancar DDEV**

   ```bash
   git clone https://github.com/DiegoCastro93/dm-ir-diego-castro.git
   cd dm-ir-diego-castro
   ddev start
   ```

   Al arrancar, DDEV crea un `app/etc/env.php` base (marcado con `#ddev-generated`) con la conexión a la base de datos `db` y la fecha de instalación (`install/date`). No hay que borrarlo: Magento necesita esa fecha para considerarse instalado, y `setup:config:set` no la escribe.

2. **Configurar las claves de composer e instalar dependencias**

   ```bash
   cp auth.json.sample auth.json
   # Editar auth.json y reemplazar <public-key> y <private-key> por tus claves
   ddev composer install
   ```

   `auth.json` está en `.gitignore`, así que las claves no se versionan.

3. **Importar el dump**

   ```bash
   ddev import-db --file=/ruta/al/dm-ir-diego-castro.sql.gz
   ```

   Si copias el dump dentro del proyecto, `*.sql` y `*.sql.gz` también están en `.gitignore`.

4. **Completar `app/etc/env.php`** con la base de datos de DDEV y el frontname `admin`

   ```bash
   ddev magento setup:config:set --no-interaction \
     --db-host=db --db-name=db --db-user=db --db-password=db \
     --backend-frontname=admin \
     --document-root-is-pub=true
   ```

   - `--document-root-is-pub=true` es necesario porque el docroot de DDEV es `pub`.
   - `--no-interaction` acepta sobrescribir el frontname que genera DDEV.

5. **Actualizar, reindexar y limpiar caché**

   ```bash
   ddev magento setup:upgrade
   ddev magento indexer:reindex
   ddev magento cache:flush
   ```

   `indexer:reindex` es necesario porque el dump no incluye los índices de OpenSearch: sin él, las páginas de categoría y la búsqueda aparecen vacías.

6. *(Opcional)* Usar el modo developer, que es el que se usó durante el desarrollo:

   ```bash
   ddev magento deploy:mode:set developer
   ```

### Opción B: instalación limpia con sample data

```bash
git clone https://github.com/DiegoCastro93/dm-ir-diego-castro.git
cd dm-ir-diego-castro
ddev start
cp auth.json.sample auth.json   # editar con tus claves
ddev composer install
ddev magento setup:install \
  --base-url=https://dm-ir-diego-castro.ddev.site/ \
  --db-host=db --db-name=db --db-user=db --db-password=db \
  --backend-frontname=admin \
  --admin-firstname=<nombre> --admin-lastname=<apellido> --admin-email=<email> \
  --admin-user=<usuario> --admin-password=<contraseña> \
  --language=en_US \
  --search-engine=opensearch --opensearch-host=opensearch --opensearch-port=9200 \
  --document-root-is-pub=true
ddev magento indexer:reindex
ddev magento cache:flush
```

- **Sample data:** sus paquetes están en `composer.json` y habilitados en `app/etc/config.php`, así que `setup:install` lo instala automáticamente.
- **Tema:** se asigna solo, gracias al Data Patch `AssignCustomTheme`. Ese patch se ejecuta después del de `Magento_ThemeSampleData`, que asigna Luma.
- **Configuración del admin:** el atributo **Fabricante** y la regla de carrito con el cupón **BAGS20** **solo vienen en el dump** (opción A). En una instalación limpia no existen.

## URLs de prueba

| URL | Qué se ve |
|---|---|
| https://dm-ir-diego-castro.ddev.site/ | Home con el tema `Vendor/customtheme` y el logo nuevo |
| https://dm-ir-diego-castro.ddev.site/helloworld/index/index | Texto "Hola Mundo desde mi módulo" (`Vendor_HelloWorld`) |
| https://dm-ir-diego-castro.ddev.site/joust-duffle-bag.html | Título del producto en rojo, texto "Descripción modificada por Vendor_Module" en la pestaña *Details* y atributo *Fabricante* en *More Information* |
| https://dm-ir-diego-castro.ddev.site/admin | Panel de administración |

**Acceso al admin:** el usuario y la contraseña se envían por correo; no están en el repositorio. La autenticación en dos pasos (`Magento_TwoFactorAuth`) está deshabilitada en `app/etc/config.php` para el entorno local.

## Estructura de la solución

- `app/code/Vendor/HelloWorld` (**Vendor_HelloWorld**): controlador frontend en `/helloworld/index/index` que muestra "Hola Mundo desde mi módulo".
- `app/code/Vendor/ProductDescription` (**Vendor_ProductDescription**): preference de `Magento\Catalog\Block\Product\View\Description` que añade "Descripción modificada por Vendor_Module" debajo de la descripción del producto.
- `app/code/Vendor/CustomTheme` (**Vendor_CustomTheme**): Data Patch `AssignCustomTheme` que asigna el tema `Vendor/customtheme` en scope default.
- `app/design/frontend/Vendor/customtheme` (**tema Vendor/customtheme**): hereda de `Magento/luma`; tiene un logo SVG con los colores de la bandera de Colombia y el título del producto en rojo mediante `_extend.less`.

## Decisiones técnicas

- **Controlador con `HttpGetActionInterface`.** No se extiende `Magento\Framework\App\Action\Action`, que está deprecada. La acción solo responde a GET y recibe `PageFactory` por constructor.
- **Preference limitada al frontend y filtrada por nombre de bloque.** Se usa preference porque la prueba pide un override.
  - Está declarada en `etc/frontend/di.xml`, así que solo afecta al frontend.
  - La misma clase también renderiza `product.info.overview` (short description) y `product.info.sku`. Por eso el texto solo se añade cuando `getNameInLayout()` es `product.info.description` y la salida original no está vacía.
  - En un proyecto real sería mejor un plugin `afterToHtml`: no sustituye la clase, evita conflictos con preferences de otros módulos y puede convivir con otros plugins.
- **El tema va en `app/design`, no dentro de un módulo.** Es la ubicación estándar de Magento para un tema que no se instala con composer. Tiene su propio `registration.php`, `theme.xml` y `composer.json` (tipo `magento2-theme`).
- **Asignación del tema con un Data Patch.**
  - Busca el tema por su `theme_path` con `ThemeProviderInterface::getThemeByFullPath('frontend/Vendor/customtheme')`, nunca por un ID fijo, y lanza una excepción clara si no lo encuentra.
  - Antes de buscarlo registra los temas con `Registration::register()`. Es necesario porque en `setup:upgrade` los temas nuevos se registran en el `RecurringData` de `Magento_Theme`, que se ejecuta después de todos los data patches.
  - Guarda `design/theme/theme_id` con `WriterInterface` y después reindexa `design_config_grid` para que el admin muestre el tema correcto.
- **Estilos en `_extend.less`, con una variable y `@media-common`.** No se modifican `_theme.less` ni plantillas.
  - El color está en la variable `@vendor-product-page-title__color`.
  - La regla va dentro de `& when (@media-common = true)`, así que se compila una sola vez, en `styles-m.css`.
  - El selector es `body.catalog-product-view .page-title-wrapper.product .page-title`; la clase `catalog-product-view` la lleva el propio `<body>`.
- **`app/etc/config.php` versionado.** Así la lista de módulos habilitados es igual en todos los entornos: los `Vendor_*` habilitados y el 2FA deshabilitado. `app/etc/env.php` no se versiona porque contiene credenciales y la clave de cifrado.

## Supuestos

- El nombre "Vendor" (namespace y tema) y el texto "Vendor_Module" se mantienen tal como los pide la prueba.
- El tema se aplica en scope default: hay un solo sitio (Main Website) con una sola tienda (Default Store View).
- El rojo del título, `#ce1126`, es el mismo de la franja inferior del logo (`#CE1126`). Va en minúsculas porque lo exige el estándar LESS de Magento.
- El límite de uso del cupón por cliente solo aplica a clientes registrados. Magento lleva la cuenta por `customer_id`, así que con los invitados (grupo NOT LOGGED IN) no puede controlarlo.

## Sección 3: configuración en el admin

Esta configuración se hizo desde el admin y **solo está en el dump** (opción A).

### Atributo de producto "Fabricante"

- **Código:** `fabricante`. Tipo *Text Field*, scope *Store View*, no obligatorio.
- **Visibilidad:** *Visible on Catalog Pages on Storefront* = Yes. No se usa en búsqueda, filtros ni listados.
- **Asignación:** attribute set **Bag**, grupo *Product Details*.
- **Ejemplo:** el producto Joust Duffle Bag (`24-MB01`) tiene el valor **Nike**, que se ve en la pestaña *More Information*.

### Regla de carrito "Cyber Week - 20% Bags" (Marketing > Cart Price Rules)

- **Estado:** activa en *Main Website* para los grupos NOT LOGGED IN, General, Wholesale y Retailer.
- **Cupón:** cupón específico **`BAGS20`**, con 100 usos por cupón y 1 uso por cliente.
- **Vigencia:** del 2026-11-28 al 2026-12-27. Fuera de esas fechas el cupón no se aplica.
- **Condición:** el total de los artículos de la categoría **Bags** (ID 4) que hay en el carrito debe ser 100 o más.
- **Acción:** *Percent of product price discount* del **20 %**, aplicado solo a los productos de la categoría Bags.
  - No descuenta el envío.
  - *Discard subsequent rules* = Yes.
  - Prioridad 1.
- **Etiqueta que ve el cliente:** "Cyber Week: 20% en Bags".
- **Para probarla:** añade 3 × Joust Duffle Bag (3 × $34 = $102) y aplica el cupón `BAGS20` en el carrito.
