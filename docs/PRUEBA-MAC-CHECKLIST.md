# Checklist — Prueba de la app iOS contra el backend Adbana

Objetivo: demostrar que la app **AdbanaAR-iOS** consume la API real (carta, pedido y
seguimiento) y que el pedido aparece en el panel del restaurante.

> Este documento asume que el backend corre en la PC de desarrollo
> (`http://192.168.0.104:8080`) y que la Mac está en la **misma red Wi-Fi/LAN**.

---

## 0. Antes de empezar

- [ ] El backend responde desde la Mac:
      `curl http://192.168.0.104:8080/api/health`
      → debe devolver `"status":"ok"`.
- [ ] Existe un restaurante **publicado**:
      `curl http://192.168.0.104:8080/api/restaurantes`
      → debe listar al menos uno (ej. `yurakuna-2`).
- [ ] Firewall de Windows con la regla `Adbana local 8080` activa.
- [ ] Postgres (5432) y Adminer (8085) **no** expuestos a la LAN.

Si el paso 0 falla, no sigas: la app tampoco va a conectar.

---

## 1. Clonar y configurar

```bash
git clone https://github.com/Dikey2/AdbanaAR-iOS.git
cd AdbanaAR-iOS
cp Configs/Local.xcconfig.example Configs/Local.xcconfig
```

Editar `Configs/Local.xcconfig`:

```xcconfig
DEVELOPMENT_TEAM = TU_TEAM_ID
ADBANA_BUNDLE_ID = pe.edu.tecsup.adbana.ar.tunombre
ADBANA_API_BASE_URL = http:/$()/192.168.0.104:8080
```

- `DEVELOPMENT_TEAM`: tu Team ID de Apple (Xcode → Settings → Accounts).
- `ADBANA_BUNDLE_ID`: cámbialo por uno propio (evita choques con el de tu compañero).
- `http:/$()/` es el truco del repo para que `//` no se lea como comentario.
- `Local.xcconfig` se incluye **al final** de `Debug.xcconfig` y `Release.xcconfig`,
  por lo que **sobrescribe** la URL base en ambos. No hace falta tocar esos archivos.
- **No** subas `Local.xcconfig` (ya está en `.gitignore`).

- [ ] Archivo creado con la IP correcta.

---

## 2. Compilar en Debug

**Requisitos:** macOS con Xcode 16+ (la app usa iOS 18 como mínimo).
La primera vez, Xcode descarga dependencias de Firebase por SPM (2-5 min).

- [ ] Abrir `AdbanaAR.xcodeproj` en Xcode.
- [ ] Esperar a que diga **"Resolving Package Dependencies"** y termine.
- [ ] Esquema **AdbanaAR**, configuración **Debug**, destino un **simulador de iPhone** (p. ej. iPhone 16).
- [ ] `Cmd + R` → la app abre sin errores de compilación.

**Notas:**
- En el simulador, `localhost` es la Mac; por eso usamos la IP LAN de la PC.
- `GoogleService-Info.plist` no está en el repo (está en `.gitignore`). La app lo
  tolera: si falta, Firebase se desactiva solo y no rompe el arranque.
- Si ves un error de firma, revisa `DEVELOPMENT_TEAM` en `Local.xcconfig`.

---

## 3. Probar la conexión dentro de la app

- [ ] Buscar el restaurante **YURAKUNA** (`yurakuna-2`) en la pantalla de inicio.
      Si no aparece, abrir la carta por slug/QR.
- [ ] La carta muestra **PLATO (S/30.00)** y **PLATO2 (S/40.00)**.
- [ ] Abrir un producto → se ve el visor 3D (modelo `plato-prototipo.glb`).
- [ ] Agregar al carrito → elegir **Recojo** → completar nombre → confirmar pedido.
- [ ] La app muestra confirmación con número de pedido y estado.

**Evidencia:** captura de pantalla del pedido creado.

---

## 4. Verificar en el panel (el hito)

- [ ] Abrir `http://192.168.0.104:8080/panel` en la Mac.
- [ ] Iniciar sesión con el dueño del restaurante.
- [ ] El pedido de la app aparece en **cocina / operación** con el mismo total.
- [ ] Cambiar el estado en el panel y ver que el **seguimiento** de la app se actualiza.

**Si el pedido aparece en el panel, la conexión está demostrada.** ✅

---

## 5. Repetir contra la nube (Release)

Solo cuando la nube tenga restaurante publicado:

```xcconfig
# En Configs/Local.xcconfig (sobrescribe Debug y Release)
ADBANA_API_BASE_URL = https:/$()/3.143.255.64.nip.io
```

- [ ] `curl https://3.143.255.64.nip.io/api/health` → `ok`.
- [ ] `curl https://3.143.255.64.nip.io/api/restaurantes` → lista el restaurante.
- [ ] Compilar en **Release** (Archive) y repetir los pasos 3 y 4.

Una URL `http://` remota es rechazada por `AppConfig`; en la nube **debe** ser `https://`.
No es necesario tocar `Release.xcconfig`: `Local.xcconfig` lo sobrescribe.

---

## 6. Compilar sin abrir Xcode (línea de comandos)

```bash
# Compilar para simulador
xcodebuild -project AdbanaAR.xcodeproj -scheme AdbanaAR \
  -destination 'platform=iOS Simulator,name=iPhone 16' \
  -configuration Debug build

# Correr los tests
xcodebuild test -project AdbanaAR.xcodeproj -scheme AdbanaAR \
  -destination 'platform=iOS Simulator,name=iPhone 16'
```

Si el build termina con `** BUILD SUCCEEDED **`, la app compila.
Para generar el `.ipa` (Release), usa `xcodebuild archive` y luego `xcodebuild -exportArchive`.

---

## Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| "No se pudo conectar" | Mac en otra red | Misma Wi-Fi; o túnel `cloudflared`/`ngrok` |
| Timeout solo desde la Mac | Firewall | Regla TCP 8080 activa en perfil correcto |
| Funcionaba y dejó de hacerlo | IP dinámica de la PC | `ipconfig`, actualizar `Local.xcconfig` |
| 404 en la carta | Slug mal escrito o no publicado | `UPDATE restaurantes SET publicado=true ...` |
| 422 al pedir | Falta nombre/dirección según modalidad | Revisar formulario |
| App rechaza la URL | `http://` remoto | Usar `https://` |

---

## Si no tienes Mac

La app iOS **no se puede ejecutar** fuera de macOS. Alternativas de evidencia:

1. **Smoke test** (Windows/Mac/Linux):
   `node tools/smoke-test.mjs --base http://192.168.0.104:8080`
   Demuestra que el backend responde exactamente lo que la app espera.
2. **Compañero con Mac**: que clone la rama, ponga la URL y haga un pedido.
3. **App Flutter** del repo (`flutter/`): consume la misma API y corre en Windows/Android.
4. **Mac en la nube** (MacinCloud, etc.): de pago, solo si necesitas verlo tú.

Lo que el smoke test **no** prueba: que la UI de iOS compile y se vea bien.
Eso requiere Xcode sí o sí.
