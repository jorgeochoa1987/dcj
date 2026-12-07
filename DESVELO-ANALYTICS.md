# Analytics y Contador de Desvelo

Este documento explica cómo funciona el sistema de tracking del juego Desvelo y cómo consultar las estadísticas.

## 1. Google Analytics 4

### Configuración del ID de GA4

El juego Desvelo inyecta automáticamente el código de Google Analytics 4 en el `<head>` del HTML.

**🎉 Configuración automática:**

El tema **detecta automáticamente** el ID de GA/GTM que ya usa devconjorge.com:

1. ✅ Busca en la constante `DCJ_GA_ID` (variable de entorno)
2. ✅ Busca en la opción `dcj_ga_id` (configuración manual)
3. ✅ **Detecta el ID que ya usa Site Kit u otros plugins**
4. ✅ Si no encuentra nada, usa `GT-K4TL9JKM` (el ID actual del sitio)

**Resultado:** No necesitas configurar nada en Coolify, el tracking funciona de inmediato.

### Configuración manual (opcional)

Si quieres usar un ID diferente al del sitio, usa una de estas opciones:

#### Opción A: Variable de entorno (recomendado para Coolify)

Define la constante `DCJ_GA_ID` en el archivo `wp-config.php` usando una variable de entorno:

```php
define( 'DCJ_GA_ID', getenv('DCJ_GA_ID') ?: '' );
```

Luego, en Coolify, agrega la variable de entorno:
- **Nombre**: `DCJ_GA_ID`
- **Valor**: Tu ID de GA4 (ejemplo: `G-XXXXXXXXXX` o `GT-XXXXXXXXX`)

#### Opción B: Opción de WordPress

Desde la consola de WordPress o phpMyAdmin, ejecuta:

```sql
INSERT INTO wp_options (option_name, option_value, autoload) 
VALUES ('dcj_ga_id', 'G-XXXXXXXXXX', 'no')
ON DUPLICATE KEY UPDATE option_value = 'G-XXXXXXXXXX';
```

O desde WP-CLI:

```bash
wp option update dcj_ga_id 'G-XXXXXXXXXX'
```

### IDs soportados

El tema acepta estos formatos de ID:
- `G-XXXXXXXXXX` (Google Analytics 4)
- `GT-XXXXXXXXXX` (Google Tag Manager)
- `GTM-XXXXXXX` (Google Tag Manager legacy)
- `AW-XXXXXXXXXX` (Google Ads)
- `DC-XXXXXXXXXX` (Campaign Manager)

### Verificación

Visita https://devconjorge.com/desvelo/ y:

1. Abre las DevTools del navegador
2. Ve a la pestaña Network
3. Busca requests a `googletagmanager.com` y `google-analytics.com`
4. Los parámetros UTM (`utm_source`, `utm_medium`, `utm_campaign`) se registrarán automáticamente

### URLs de campaña

**WhatsApp:**
```
https://devconjorge.com/desvelo/?utm_source=whatsapp&utm_medium=canal&utm_campaign=desvelo
```

**Telegram:**
```
https://devconjorge.com/desvelo/?utm_source=telegram&utm_medium=canal&utm_campaign=desvelo
```

## 2. Contador del lado del servidor

El tema registra automáticamente cada visita a `/desvelo/` sin guardar IPs ni datos personales.

### ¿Qué se registra?

- **Fecha** (día): `2026-12-06`
- **Origen** (`utm_source`): `whatsapp`, `telegram`, `directo`, etc.
- **Contador**: Número de visitas

**Ejemplo de datos:**

```json
{
  "2026-12-06": {
    "whatsapp": 45,
    "telegram": 23,
    "directo": 12
  },
  "2026-12-07": {
    "whatsapp": 67,
    "telegram": 31,
    "directo": 8
  }
}
```

### Almacenamiento

Los datos se guardan en la opción de WordPress `dcj_desvelo_stats` (tabla `wp_options`).

## 3. Consultar las estadísticas

### Endpoint de API REST

```
GET /wp-json/dcj/v1/desvelo-stats
```

### Autenticación

El endpoint requiere **una de estas dos formas de autenticación:**

#### Opción A: Usuario administrador de WordPress

Si estás autenticado como administrador en WordPress, puedes acceder directamente desde el navegador:

```
https://devconjorge.com/wp-json/dcj/v1/desvelo-stats
```

#### Opción B: Token de acceso (recomendado para scripts)

**1. Generar un token seguro:**

```bash
openssl rand -hex 32
# Ejemplo de salida: a1b2c3d4e5f6...
```

**2. Configurar el token en Coolify:**

Ve a tu servicio en Coolify y agrega la variable de entorno:
- **Nombre**: `DCJ_STATS_TOKEN`
- **Valor**: El token generado (ejemplo: `a1b2c3d4e5f6...`)

**3. Agregar la constante en `wp-config.php`:**

```php
define( 'DCJ_STATS_TOKEN', getenv('DCJ_STATS_TOKEN') ?: '' );
```

**4. Consultar con el token:**

```bash
curl -H "X-DCJ-Stats-Token: a1b2c3d4e5f6..." \
  https://devconjorge.com/wp-json/dcj/v1/desvelo-stats
```

### Respuesta del endpoint

```json
{
  "success": true,
  "total_visitas": 186,
  "total_por_source": {
    "whatsapp": 112,
    "telegram": 54,
    "directo": 20
  },
  "por_dia": {
    "2026-12-07": {
      "whatsapp": 67,
      "telegram": 31,
      "directo": 8
    },
    "2026-12-06": {
      "whatsapp": 45,
      "telegram": 23,
      "directo": 12
    }
  },
  "ultimo_acceso": "2026-12-07 15:30:45"
}
```

### Ejemplos de consulta

#### Desde JavaScript (navegador, autenticado como admin)

```javascript
fetch('/wp-json/dcj/v1/desvelo-stats')
  .then(res => res.json())
  .then(data => console.log('Total visitas:', data.total_visitas));
```

#### Desde Node.js / scripts (con token)

```javascript
const token = 'a1b2c3d4e5f6...';
fetch('https://devconjorge.com/wp-json/dcj/v1/desvelo-stats', {
  headers: { 'X-DCJ-Stats-Token': token }
})
  .then(res => res.json())
  .then(data => console.log(data));
```

#### Desde Python (con token)

```python
import requests

token = 'a1b2c3d4e5f6...'
headers = {'X-DCJ-Stats-Token': token}
response = requests.get(
    'https://devconjorge.com/wp-json/dcj/v1/desvelo-stats',
    headers=headers
)
print(response.json())
```

## 4. Rendimiento

- ✅ El registro de visitas usa `update_option()` nativo de WordPress (muy rápido)
- ✅ No afecta la carga del juego (el contador se ejecuta antes de servir el HTML)
- ✅ La inyección de GA4 es una simple sustitución de texto en memoria
- ✅ No hay queries SQL adicionales ni archivos externos

## 5. Expiración

Después del **18 de diciembre de 2026 a las 23:59 hora de Bogotá**, la página mostrará "Este juego ya no está disponible" y el contador dejará de registrar visitas.

Los datos históricos permanecen en la base de datos y pueden consultarse normalmente.

## 6. Resumen de configuración en Coolify

### Variables de entorno opcionales

| Variable | Requerido | Ejemplo | Descripción |
|----------|-----------|---------|-------------|
| `DCJ_GA_ID` | ❌ Opcional | `G-XXXXXXXXXX` o `GT-XXXXXXXXX` | ID personalizado de Google Analytics 4 o Tag Manager |
| `DCJ_STATS_TOKEN` | ❌ Opcional | `a1b2c3d4e5f6...` | Token para consultar estadísticas |

### Comportamiento sin configuración

**Sin `DCJ_GA_ID`:**
- ✅ El tema **detecta automáticamente** el ID que ya usa el sitio
- ✅ Si no lo encuentra, usa `GT-K4TL9JKM` (ID actual de devconjorge.com)
- ✅ El tracking con GA funciona sin configurar nada

**Sin `DCJ_STATS_TOKEN`:**
- ✅ Los administradores de WordPress pueden consultar las estadísticas
- ❌ Los scripts externos no pueden acceder sin el token

**El contador del servidor funciona siempre**, sin necesidad de configuración adicional.
