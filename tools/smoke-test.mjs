#!/usr/bin/env node
/**
 * Smoke test de la API de Adbana.
 *
 * Valida exactamente los endpoints que consume la app iOS:
 *   1. GET  /api/health
 *   2. GET  /api/restaurantes
 *   3. GET  /api/carta/{slug}
 *   4. POST /api/carta/{slug}/pedidos        (idempotente)
 *   5. GET  /api/carta/{slug}/seguimiento
 *
 * Uso:
 *   node tools/smoke-test.mjs
 *   node tools/smoke-test.mjs --base http://192.168.0.104:8080 --slug yurakuna-2
 *   node tools/smoke-test.mjs --base https://mi-dominio.com --escribir
 *
 * Seguridad: contra un host NO local, las pruebas de escritura (pedido)
 * se omiten salvo que pases --escribir explícitamente.
 */

const args = process.argv.slice(2);
function opt(name, def) {
  const i = args.indexOf(`--${name}`);
  if (i === -1) return def;
  const v = args[i + 1];
  return v && !v.startsWith("--") ? v : true;
}
if (args.includes("--help") || args.includes("-h")) {
  console.log(`Uso: node tools/smoke-test.mjs [opciones]

  --base <url>     URL base del backend (default: http://localhost:8080)
  --slug <slug>    Restaurante a probar (default: el primero publicado)
  --escribir       Permite crear un pedido de prueba contra un host remoto
  --help           Muestra esta ayuda`);
  process.exit(0);
}

const base = String(opt("base", process.env.ADBANA_BASE_URL ?? "http://localhost:8080")).replace(/\/+$/, "");
const slugArg = opt("slug", process.env.ADBANA_SLUG ?? null);
const permitirEscritura = opt("escribir", false) === true;

const host = new URL(base).hostname;
const esLocal = /^(localhost|127\.0\.0\.1|::1)$/.test(host)
  || /^10\./.test(host)
  || /^192\.168\./.test(host)
  || /^172\.(1[6-9]|2\d|3[01])\./.test(host)
  || host.endsWith(".local");

const ok = (m) => console.log(`  \x1b[32m✓\x1b[0m ${m}`);
const bad = (m) => console.log(`  \x1b[31m✗\x1b[0m ${m}`);
const warn = (m) => console.log(`  \x1b[33m!\x1b[0m ${m}`);
const info = (m) => console.log(`    ${m}`);

let fallos = 0;
let omitidos = 0;

async function req(method, path, body) {
  const res = await fetch(base + path, {
    method,
    headers: { Accept: "application/json", ...(body ? { "Content-Type": "application/json" } : {}) },
    body: body ? JSON.stringify(body) : undefined,
    signal: AbortSignal.timeout(20000),
  });
  const text = await res.text();
  let json = null;
  try { json = text ? JSON.parse(text) : null; } catch { /* no JSON */ }
  return { status: res.status, json, text };
}

function check(nombre, fn) {
  return fn().then(() => {}).catch((e) => {
    fallos++;
    bad(`${nombre}: ${e.message}`);
  });
}

function expect(cond, msg) {
  if (!cond) throw new Error(msg);
}

console.log(`\n\x1b[1mSmoke test Adbana\x1b[0m`);
console.log(`  base : ${base}`);
console.log(`  host : ${esLocal ? "local/LAN" : "remoto"}${esLocal ? "" : permitirEscritura ? " (escritura permitida)" : " (solo lectura)"}`);
console.log("");

let slug = slugArg;
let producto = null;
let pedido = null;

await check("1/5 health", async () => {
  const r = await req("GET", "/api/health");
  expect(r.status === 200, `HTTP ${r.status}`);
  expect(r.json?.status === "ok", "status != ok");
  const s = r.json.services ?? {};
  ok(`health 200 — app:${s.app?.status} db:${s.database?.status} cache:${s.cache?.status}`);
});

await check("2/5 restaurantes", async () => {
  const r = await req("GET", "/api/restaurantes");
  expect(r.status === 200, `HTTP ${r.status}`);
  const lista = r.json?.data ?? [];
  expect(Array.isArray(lista), "respuesta sin data[]");
  if (slug) {
    const encontrado = lista.find((x) => x.slug === slug);
    if (encontrado) {
      ok(`restaurantes 200 — "${slug}" publicado (${lista.length} en catálogo)`);
    } else {
      // La app también abre por código/QR aunque no esté publicado; solo no aparece en el buscador.
      warn(`restaurantes 200 — "${slug}" NO está publicado: no saldrá en el buscador, pero la app puede abrirlo por código/QR`);
      info("para que aparezca en el buscador: UPDATE restaurantes SET publicado = true ...");
    }
  } else {
    expect(lista.length > 0, "no hay restaurantes publicados (publicado=true)");
    slug = lista[0].slug;
    ok(`restaurantes 200 — usando "${slug}" (${lista.length} en catálogo)`);
  }
});

await check("3/5 carta", async () => {
  const r = await req("GET", `/api/carta/${encodeURIComponent(slug)}`);
  expect(r.status === 200, `HTTP ${r.status}`);
  expect(r.json?.restaurante?.slug === slug, "slug distinto en la respuesta");
  expect(Array.isArray(r.json?.carta), "respuesta sin carta[]");
  const productos = r.json.carta.flatMap((c) => c.productos ?? []);
  expect(productos.length > 0, "la carta no tiene productos");
  producto = productos.find((p) => p.disponible) ?? productos[0];
  ok(`carta 200 — ${productos.length} producto(s); usando "${producto.nombre}" (${producto.precio})`);
  if (producto.modelo_3d) info(`modelo 3D: ${producto.modelo_3d}`);
  if (!producto.disponible) warn("ningún producto disponible=true; se usará uno no disponible");
});

const puedeEscribir = esLocal || permitirEscritura;
if (!puedeEscribir) {
  omitidos += 2;
  warn("4/5 pedido: OMITIDO (host remoto sin --escribir)");
  warn("5/5 seguimiento: OMITIDO (depende del pedido)");
} else {
  const clave = crypto.randomUUID();
  const cuerpo = {
    clave_operacion: clave,
    cliente_nombre: "Smoke Test",
    tipo: "recojo",
    items: [{ producto_id: producto.id, cantidad: 1 }],
  };

  await check("4/5 pedido idempotente", async () => {
    const r1 = await req("POST", `/api/carta/${encodeURIComponent(slug)}/pedidos`, cuerpo);
    expect(r1.status === 201, `primer POST devolvió HTTP ${r1.status}: ${r1.text.slice(0, 200)}`);
    expect(r1.json?.pedido_id, "respuesta sin pedido_id");
    pedido = r1.json;

    const r2 = await req("POST", `/api/carta/${encodeURIComponent(slug)}/pedidos`, cuerpo);
    expect(r2.status === 201, `reintento devolvió HTTP ${r2.status}`);
    expect(r2.json?.pedido_id === pedido.pedido_id, "el reintento creó OTRO pedido (idempotencia rota)");
    ok(`pedido 201 — #${pedido.pedido_id} total ${pedido.total} (reintento = mismo pedido)`);

    const distinto = { ...cuerpo, cliente_nombre: "Otro nombre" };
    const r3 = await req("POST", `/api/carta/${encodeURIComponent(slug)}/pedidos`, distinto);
    expect(r3.status === 409, `misma clave con otro cuerpo debió dar 409, dio ${r3.status}`);
    info("misma clave + otro cuerpo → 409 ✓");
  });

  await check("5/5 seguimiento", async () => {
    expect(pedido?.seguimiento_token, "el pedido no devolvió seguimiento_token");
    const r = await req("GET", `/api/carta/${encodeURIComponent(slug)}/seguimiento?token=${encodeURIComponent(pedido.seguimiento_token)}`);
    expect(r.status === 200, `HTTP ${r.status}`);
    expect(r.json?.pedido_id === pedido.pedido_id, "pedido_id distinto");
    ok(`seguimiento 200 — #${r.json.pedido_id} estado "${r.json.estado}" total ${r.json.total}`);
  });
}

console.log("");
if (fallos === 0) {
  console.log(`\x1b[32m\x1b[1mRESULTADO: OK\x1b[0m — el contrato que usa la app iOS responde correctamente.${omitidos ? ` (${omitidos} prueba(s) omitida(s))` : ""}\n`);
  process.exit(0);
} else {
  console.log(`\x1b[31m\x1b[1mRESULTADO: ${fallos} FALLO(S)\x1b[0m — revisa los mensajes de arriba.\n`);
  process.exit(1);
}
