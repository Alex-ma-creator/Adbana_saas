# ---------------------------------------------------------------------------
#  probar-conexion.ps1
#  Verifica que el backend de Adbana responde el contrato que consume la app
#  iOS: salud, catalogo, carta, modelo 3D, panel, pedido idempotente y
#  seguimiento.
#
#  Lo invoca probar-conexion.cmd. Tambien se puede ejecutar directo:
#    powershell -NoProfile -ExecutionPolicy Bypass -File tools\probar-conexion.ps1
#
#  Por seguridad, contra un host remoto NO crea pedidos salvo --escribir.
# ---------------------------------------------------------------------------
#requires -Version 5.1

$ErrorActionPreference = "Continue"
$ProgressPreference = "SilentlyContinue"
try { [Console]::OutputEncoding = [System.Text.Encoding]::UTF8 } catch { }
try {
  [Net.ServicePointManager]::SecurityProtocol =
    [Net.SecurityProtocolType]::Tls12 -bor [Net.SecurityProtocolType]::Tls11
} catch { }

# --- argumentos (acepta --base y -base) ------------------------------------
$Base = "http://localhost:8080"
$Slug = ""
$Escribir = $false

$i = 0
while ($i -lt $args.Count) {
  $a = [string]$args[$i]
  switch -Regex ($a) {
    '^--?base$'     { $i++; if ($i -lt $args.Count) { $Base = [string]$args[$i] } }
    '^--?slug$'     { $i++; if ($i -lt $args.Count) { $Slug = [string]$args[$i] } }
    '^--?escribir$' { $Escribir = $true }
    '^--?h(elp)?$'  { Show-Ayuda; exit 0 }
    default {
      Write-Host ""
      Write-Host "  Opcion no reconocida: $a" -ForegroundColor Red
      Write-Host "  Usa --help para ver las opciones."
      exit 2
    }
  }
  $i++
}

function Show-Ayuda {
  Write-Host ""
  Write-Host "  Uso: probar-conexion.cmd [--base URL] [--slug SLUG] [--escribir]"
  Write-Host ""
  Write-Host "    --base URL    Backend a probar (por defecto http://localhost:8080)"
  Write-Host "    --slug SLUG   Restaurante a probar (por defecto el primero activo)"
  Write-Host "    --escribir    Permite crear un pedido de prueba en un host remoto"
  Write-Host "    --help        Muestra esta ayuda"
  Write-Host ""
  Write-Host "  Ejemplos:"
  Write-Host "    probar-conexion.cmd"
  Write-Host "    probar-conexion.cmd --base https://3.143.255.64.nip.io --slug mi-restaurante"
  Write-Host ""
}

# --- utilidades -------------------------------------------------------------
$script:Ok = 0
$script:Aviso = 0
$script:Fallo = 0

function Ok($msg)    { Write-Host "   [OK]    $msg" -ForegroundColor Green;  $script:Ok++ }
function Aviso($msg) { Write-Host "   [AVISO] $msg" -ForegroundColor Yellow; $script:Aviso++ }
function Fallo($msg) { Write-Host "   [FALLO] $msg" -ForegroundColor Red;    $script:Fallo++ }
function Detalle($msg) { Write-Host "           $msg" -ForegroundColor DarkGray }

function Invoke-Probe {
  param(
    [string]$Url,
    [string]$Method = "GET",
    $Json = $null
  )
  $params = @{
    Uri         = $Url
    Method      = $Method
    UseBasicParsing = $true
    TimeoutSec  = 20
    Headers     = @{ Accept = "application/json" }
  }
  if ($null -ne $Json) {
    $params.Body = [System.Text.Encoding]::UTF8.GetBytes(($Json | ConvertTo-Json -Depth 6 -Compress))
    $params.ContentType = "application/json; charset=utf-8"
  }
  try {
    $r = Invoke-WebRequest @params
    $type = $r.Headers["Content-Type"]
    if ($type -is [array]) { $type = ($type -join "; ") }
    return [pscustomobject]@{
      Code = [int]$r.StatusCode
      Body = $r.Content
      Type = $type
      Size = [int64]$r.RawContentLength
    }
  } catch {
    $resp = $_.Exception.Response
    $code = 0
    $body = ""
    if ($null -ne $resp) {
      try { $code = [int]$resp.StatusCode } catch { $code = 0 }
      try {
        $stream = $resp.GetResponseStream()
        if ($null -ne $stream) { $body = (New-Object System.IO.StreamReader($stream)).ReadToEnd() }
      } catch { }
    }
    return [pscustomobject]@{ Code = $code; Body = $body; Type = $null; Size = 0 }
  }
}

function Convert-Safe($text) {
  if ([string]::IsNullOrWhiteSpace($text)) { return $null }
  try { return $text | ConvertFrom-Json } catch { return $null }
}

# --- cabecera ---------------------------------------------------------------
$Base = $Base.TrimEnd("/")
if ($Base -notmatch '^https?://') { $Base = "http://$Base" }

try {
  $h = ([Uri]$Base).Host
} catch {
  Write-Host ""
  Write-Host "  URL invalida: $Base" -ForegroundColor Red
  exit 2
}

$esLocal = ($h -eq "localhost") -or ($h -eq "127.0.0.1") -or ($h -eq "::1") -or
           ($h -match '^192\.168\.') -or ($h -match '^10\.') -or
           ($h -match '^172\.(1[6-9]|2\d|3[01])\.') -or ($h -like "*.local")

$modo = if ($esLocal) { "local / LAN" } elseif ($Escribir) { "remoto con escritura" } else { "remoto solo lectura" }

Write-Host ""
Write-Host "   =========================================================="
Write-Host "    Prueba de conexion Adbana"
Write-Host "   =========================================================="
Write-Host "    Base    : $Base"
if ($Slug) { Write-Host "    Slug    : $Slug" } else { Write-Host "    Slug    : (el primero publicado)" }
Write-Host "    Modo    : $modo"
Write-Host ""

# --- 1. salud ---------------------------------------------------------------
$r = Invoke-Probe "$Base/api/health"
$j = Convert-Safe $r.Body
if ($r.Code -eq 200 -and $j.status -eq "ok") {
  $db = $j.services.database.latency_ms
  $cache = $j.services.cache.latency_ms
  Ok "health 200 - app:ok  db:ok (${db} ms)  cache:ok (${cache} ms)"
} else {
  Fallo "health HTTP $($r.Code) estado=$($j.status)"
}

# --- 2. catalogo ------------------------------------------------------------
$r = Invoke-Probe "$Base/api/restaurantes"
$cat = Convert-Safe $r.Body
if ($r.Code -ne 200) {
  Fallo "catalogo HTTP $($r.Code)"
} elseif ([int]$cat.total -eq 0) {
  Aviso "catalogo 200 pero 0 restaurantes activos"
  Detalle "crea un restaurante desde el panel del SaaS"
} else {
  Ok "catalogo 200 - $($cat.total) restaurante(s) activo(s)"
}

# --- 3. carta ---------------------------------------------------------------
if (-not $Slug -and $cat -and $cat.data.Count -gt 0) { $Slug = [string]$cat.data[0].slug }

if (-not $Slug) {
  Fallo "carta: no hay slug para probar"
} else {
  $r = Invoke-Probe "$Base/api/carta/$Slug"
  $carta = Convert-Safe $r.Body
  if ($r.Code -eq 200) {
    $productos = @($carta.carta | ForEach-Object { $_.productos })
    Ok "carta 200 - `"$Slug`" con $($productos.Count) producto(s)"
  } else {
    Fallo "carta HTTP $($r.Code) para `"$Slug`""
  }
}

# --- 4. modelo 3D -----------------------------------------------------------
$producto = $null
if ($carta -and $carta.carta) {
  $producto = @($carta.carta | ForEach-Object { $_.productos })[0]
}

if ($null -eq $producto) {
  Aviso "modelo 3D: no se pudo obtener un producto"
} else {
  $r = Invoke-Probe "$Base/api/carta/$Slug/productos/$($producto.id)/modelo"
  if ($r.Code -eq 200) {
    $kb = [math]::Round($r.Size / 1KB, 1)
    Ok "modelo 3D 200 - $($r.Type) ($kb KB)"
    if ($producto.modelo_3d) { Detalle "producto: $($producto.nombre) -> $($producto.modelo_3d)" }
  } else {
    Fallo "modelo 3D HTTP $($r.Code)"
  }
}

# --- 5. panel ---------------------------------------------------------------
$r = Invoke-Probe "$Base/panel"
if ($r.Code -eq 200) {
  Ok "panel 200 - interfaz del restaurante disponible"
} else {
  Fallo "panel HTTP $($r.Code)"
}

# --- 6. pedido + idempotencia + seguimiento ---------------------------------
$puedeEscribir = $esLocal -or $Escribir

if (-not $puedeEscribir) {
  Aviso "pedido y seguimiento omitidos (host remoto sin --escribir)"
} elseif ($null -eq $producto) {
  Fallo "pedido: no hay producto para pedir"
} else {
  $cuerpo = @{
    clave_operacion = [guid]::NewGuid().ToString()
    cliente_nombre  = "Prueba CMD"
    tipo            = "recojo"
    items           = @(@{ producto_id = [int]$producto.id; cantidad = 1 })
  }

  $r1 = Invoke-Probe "$Base/api/carta/$Slug/pedidos" -Method "POST" -Json $cuerpo
  $p1 = Convert-Safe $r1.Body

  if ($r1.Code -ne 201) {
    Fallo "pedido HTTP $($r1.Code)"
    Detalle ($r1.Body -replace '\s+', ' ').Substring(0, [Math]::Min(160, $r1.Body.Length))
  } else {
    $r2 = Invoke-Probe "$Base/api/carta/$Slug/pedidos" -Method "POST" -Json $cuerpo
    $p2 = Convert-Safe $r2.Body

    if ($p1.pedido_id -eq $p2.pedido_id) {
      Ok "pedido 201 - #$($p1.pedido_id) por S/ $($p1.total) (reintento devuelve el mismo)"
    } else {
      Fallo "idempotencia rota: #$($p1.pedido_id) y #$($p2.pedido_id) son distintos"
    }

    if (-not $p1.seguimiento_token) {
      Fallo "seguimiento: el pedido no devolvio token"
    } else {
      $url = "$Base/api/carta/$Slug/seguimiento?token=" + [Uri]::EscapeDataString($p1.seguimiento_token)
      $r3 = Invoke-Probe $url
      $seg = Convert-Safe $r3.Body
      if ($r3.Code -eq 200 -and $seg.pedido_id -eq $p1.pedido_id) {
        Ok "seguimiento 200 - pedido #$($seg.pedido_id) en estado `"$($seg.estado)`""
      } else {
        Fallo "seguimiento HTTP $($r3.Code)"
      }
    }
  }
}

# --- resultado --------------------------------------------------------------
Write-Host ""
Write-Host "   ----------------------------------------------------------"
if ($script:Fallo -eq 0) {
  Write-Host "    RESULTADO: OK  ($($script:Ok) correctas, $($script:Aviso) aviso(s))" -ForegroundColor Green
  Write-Host "    El contrato que usa la app iOS responde correctamente."
} else {
  Write-Host "    RESULTADO: $($script:Fallo) FALLO(S)  ($($script:Ok) correctas, $($script:Aviso) aviso(s))" -ForegroundColor Red
  Write-Host "    Revisa los mensajes marcados con [FALLO]."
}
Write-Host "   ----------------------------------------------------------"
Write-Host ""

exit $script:Fallo
