<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#181818">
    <title>Carta | Adbana</title>
    <link rel="stylesheet" href="/css/adbana.css">
    <link rel="stylesheet" href="/css/carta-visual.css?v=20261130ing3">
    <script>
        window.ADBANA_CONFIG = {
            arPublicUrl: @js(rtrim((string) env('AR_PUBLIC_URL', ''), '/')),
            arPublicBaseUrl: @js(rtrim((string) env('AR_PUBLIC_URL', ''), '/'))
        };
    </script>
    <script src="/js/vendor/jsQR.js?v=20261130ing3"></script>
    <script type="module" src="/js/ar-engine.js?v=20261130ing3"></script>
    <script src="/js/carta.js?config=20261130&v=20261130ing3"></script>
    <script defer src="/js/alpine.min.js"></script>
    <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
    <link rel="stylesheet" href="/css/carga.css?v=20261031d">
</head>
<body class="carta-publica">
<div x-data="carta(@js($slug))" x-init="cargar()" x-cloak @keydown.escape.window="if (abierto) cerrarPedido(); idiomaAbierto = false; modalAR = false" x-effect="document.body.style.overflow = abierto || pedido || modalAR || detalleActivo !== null ? 'hidden' : ''">
@include('layouts.carga', ['visible' => 'consultasBackend > 0 && (enviando || cargando)', 'bloqueante' => 'enviando'])

    <div class="estado" x-show="error && !cargando">
        <p x-text="error"></p>
        <button type="button" class="btn" @click="cargar()" x-text="t('reintentar')">Reintentar</button>
    </div>

    <main class="contenedor" x-show="!cargando && !error" :inert="abierto || !!pedido || modalAR">
        <header class="encabezado">
            <div class="encabezado-top">
                <div class="carta-identidad">
                    <template x-if="restaurante?.configuracion?.logo"><img class="carta-logo" decoding="async" fetchpriority="high" :src="restaurante.configuracion.logo" alt="Logo del restaurante" width="84" height="84"></template>
                    <div>
                        <h1 x-text="restaurante && restaurante.nombre"></h1>
                        <p x-show="restaurante?.configuracion?.descripcion" x-text="restaurante?.configuracion?.descripcion"></p>
                    </div>
                </div>
                <div class="encabezado-acciones">
                    <div class="carta-lang" @click.outside="idiomaAbierto = false">
                        <button type="button" class="carta-lang-btn" :class="{'is-open': idiomaAbierto}" :aria-label="t('cambiar_idioma')" :aria-expanded="idiomaAbierto" aria-haspopup="listbox" @click="idiomaAbierto = !idiomaAbierto">
                            <span x-text="idiomaActual.corto">ES</span>
                        </button>
                        <div class="carta-lang-menu" x-show="idiomaAbierto" role="listbox" :aria-label="t('cambiar_idioma')">
                            <template x-for="lang in idiomasDisponibles" :key="lang.codigo">
                                <button type="button" class="carta-lang-opt" :class="{active: idioma === lang.codigo}" role="option" :aria-selected="idioma === lang.codigo" @click="cambiarIdioma(lang.codigo)">
                                    <span class="carta-lang-code" x-text="lang.corto"></span>
                                    <span class="carta-lang-label" x-text="lang.nombre"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <button type="button" class="carta-carrito-header" x-ref="barraPedido" x-show="unidades > 0 && !abierto" @click="abrirPedido()" aria-label="Ver pedido">
                        <svg class="carta-carrito-icono" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="21" r="1"></circle>
                            <circle cx="20" cy="21" r="1"></circle>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                        </svg>
                        <span class="carta-carrito-cantidad" x-text="unidades"></span>
                        <span class="carta-carrito-total" x-text="money(total)"></span>
                    </button>
                </div>
            </div>
        </header>

        <p class="mesa-identificada" x-show="datosMesaNombre" x-text="datosMesaNombre"></p>
        <h2 class="categorias-titulo" x-text="t('categorias_aria')">Categorías</h2>

        <nav class="chips" :aria-label="t('categorias_aria')">
            <button type="button"
                    x-show="categorias.length > 1"
                    :aria-pressed="!categoriaSeleccionada || categoriaSeleccionada === 'todas'"
                    :class="{ activa: !categoriaSeleccionada || categoriaSeleccionada === 'todas' }"
                    @click="categoriaSeleccionada = 'todas'"
                    x-text="t('todas_categorias')">Todas</button>
            <template x-for="c in categorias" :key="c.id ?? 'otros'">
                <button type="button" :aria-pressed="categoriaActual === c" :class="{ activa: categoriaActual === c }" @click="categoriaSeleccionada = String(c.id ?? 'otros')" x-text="c.nombre"></button>
            </template>
        </nav>

        <p class="vacio" x-show="categorias.length === 0" x-text="t('carta_vacia')">Esta carta aún no tiene productos.</p>

        <template x-for="c in categoriasVisibles" :key="c.id ?? 'otros'">
            <section :id="'cat-' + (c.id ?? 'otros')">
                <h2 class="solo-lectores" x-text="c.nombre"></h2>

                <div class="carta-tarjetas">
                <template x-for="p in c.productos" :key="p.id">
                    <article class="plato">
                        <div class="foto" :class="{ 'tiene-3d': p.modelo_3d }">
                            <template x-if="p.modelo_3d">
                                <div class="visor-3d-wrap">
                                    <span class="badge-3d" aria-hidden="true">✨ 3D Interactivo</span>
                                    <model-viewer
                                        :id="'mv-' + p.id"
                                        :src="p.modelo_3d + '?v=ar8'"
                                        :ios-src="obtenerIosSrc(p)"
                                        :alt="p.nombre"
                                        camera-controls
                                        camera-orbit="0deg 65deg 105%"
                                        min-camera-orbit="auto 15deg 20%"
                                        max-camera-orbit="auto 88deg 300%"
                                        auto-rotate
                                        rotation-per-second="25deg"
                                        touch-action="pan-y"
                                        ar
                                        ar-modes="webxr scene-viewer quick-look"
                                        ar-placement="floor"
                                        ar-scale="fixed"
                                        xr-environment
                                        shadow-intensity="1.6"
                                        shadow-softness="0.75"
                                        exposure="1.1"
                                        tone-mapping="neutral"
                                        loading="eager"
                                        reveal="auto"
                                        @load="normalizarEscalaReal($event.target, p)"
                                        @ar-status="actualizarEstadoAR($event, $event.target)"
                                        @ar-tracking="actualizarTrackingAR($event, $event.target)"
                                    >
                                        <button slot="ar-button" style="display:none" aria-hidden="true"></button>
                                    </model-viewer>
                                </div>
                            </template>
                            <template x-if="!p.modelo_3d && p.imagen"><img :src="p.imagen" :alt="p.nombre" loading="lazy" decoding="async"></template>
                            <template x-if="!p.modelo_3d && !p.imagen"><span x-text="p.nombre.charAt(0).toUpperCase()"></span></template>
                        </div>

                        <div class="info">
                            <strong x-text="p.nombre"></strong>
                            <small x-show="p.descripcion" x-text="p.descripcion"></small>
                            <small class="plato-custom-badge" x-show="resumenPersonalizacionPlato(p)" x-cloak x-text="'✨ ' + resumenPersonalizacionPlato(p)"></small>
                            <div class="compra-plato"><span class="precio" x-text="money(p.precio)"></span>
                                <div class="cantidad cantidad-plato" x-show="p.disponible">
                                    <button type="button" class="redondo" :aria-label="t('quitar_aria') + p.nombre"
                                            x-show="cantidad(p) > 0" @click="quitar(p)">&minus;</button>
                                    <span x-show="cantidad(p) > 0" x-text="cantidad(p)"></span>
                                    <button type="button" class="redondo" :aria-label="t('agregar_aria') + p.nombre"
                                            :disabled="cantidad(p) >= 99" @click="agregar(p)"><span x-text="cantidad(p) > 0 ? '+' : t('pedir_plato')"></span></button>
                                </div>
                            </div>
                            <small class="estado-carrito" x-show="cantidad(p) > 0" x-text="cantidad(p) + ' ' + t('en_tu_pedido')"></small>
                            <span class="agotado" x-show="!p.disponible" x-text="t('agotado')">Agotado</span>
                        </div>

                        <div class="acciones-plato" :class="{ 'una-columna': !p.modelo_3d }">
                            <button type="button" class="btn" @click="abrirDetallePlato(p, $el.closest('.plato').querySelector('dialog.carta-detalle'))" x-text="t('detalles_plato')">Ver detalles</button>
                            <button type="button" class="btn btn-ar-accion" x-show="p.modelo_3d" :aria-label="'Ver ' + p.nombre + ' en tu mesa con Realidad Aumentada'" @click="abrirAR(p, document.getElementById('mv-' + p.id))">
                                <span class="carta-boton-texto" x-text="t('ver_en_mesa_ar')">📷 Ver en tu mesa (AR)</span>
                            </button>
                        </div>

                        <dialog :aria-label="p.nombre" class="carta-detalle" :id="'dlg-detalle-' + p.id" @click.self="cerrarDetallePlato(p, $el)" @close="detalleActivo = null; estadoModelo = 'cargando'">
                            <form method="dialog" @submit.prevent="cerrarDetallePlato(p, $el.closest('dialog.carta-detalle'))"><button class="btn" aria-label="Cerrar ficha" x-text="t('cerrar')">Cerrar</button></form>
                            <div class="detalle-cabecera"><h2 x-text="p.nombre"></h2><strong class="precio-detalle" x-text="money(p.precio)"></strong></div>
                            <p class="detalle-descripcion" x-show="p.descripcion" x-text="p.descripcion"></p>

                            <div class="ar-fallback-banner" x-show="avisoFallback3D" x-cloak role="alert">
                                <p x-text="avisoFallback3D"></p>
                                <small>👆 Puedes quitar o aumentar ingredientes y girar el plato 3D aquí mismo con el dedo o mouse, o abrir la carta en tu celular.</small>
                                <button type="button" class="btn-sec btn-qr-cel" @click="abrirModalQrEscritorio(p)">
                                    📲 Escanear QR con otro celular
                                </button>
                            </div>

                            <template x-if="p.modelo_3d">
                                <div class="detalle-3d-wrap">
                                    <span class="badge-3d" aria-hidden="true">✨ Configurador 3D 360°</span>
                                    <div class="visor-config-modal-3d"
                                         :id="'visor-config-modal-' + p.id"
                                         x-show="visorModal3DCustomActivo[p.id]"></div>
                                    <model-viewer
                                        x-show="!visorModal3DCustomActivo[p.id]"
                                        :id="'mv-modal-' + p.id"
                                        :src="p.modelo_3d + '?v=ar8'"
                                        :ios-src="obtenerIosSrc(p)"
                                        :poster="p.imagen || null"
                                        :alt="p.nombre"
                                        camera-controls
                                        camera-orbit="0deg 65deg 105%"
                                        min-camera-orbit="auto 15deg 20%"
                                        max-camera-orbit="auto 88deg 300%"
                                        auto-rotate
                                        rotation-per-second="20deg"
                                        touch-action="pan-y"
                                        ar
                                        ar-modes="webxr scene-viewer quick-look"
                                        ar-placement="floor"
                                        ar-scale="fixed"
                                        xr-environment
                                        shadow-intensity="1.6"
                                        shadow-softness="0.75"
                                        exposure="1.1"
                                        tone-mapping="neutral"
                                        loading="lazy"
                                        reveal="auto"
                                        @load="estadoModelo = 'listo'; normalizarEscalaReal($event.target, p)"
                                        x-on:error="estadoModelo = 'error'"
                                        @ar-status="actualizarEstadoAR($event, $event.target)"
                                        @ar-tracking="actualizarTrackingAR($event, $event.target)"
                                    >
                                        <button slot="ar-button" style="display:none" aria-hidden="true"></button>
                                        <div class="ar-hud-escaneo" @beforexrselect.prevent>
                                            Apunta al QR de la mesa
                                        </div>
                                        <div class="ar-lock-shield" :class="{ 'is-locked': ancladoFijo }"
                                             @beforexrselect.prevent
                                             @pointerdown.stop
                                             @touchstart.stop></div>
                                    </model-viewer>

                                    <div class="configurador-3d-panel">
                                        <div class="configurador-3d-header">
                                            <span>✨ Personaliza tus ingredientes en 3D</span>
                                            <small>Toca para quitar o agregar en tiempo real</small>
                                        </div>
                                        <div class="configurador-3d-chips">
                                            <template x-for="ing in obtenerChipsIngredientes(p)" :key="ing.id">
                                                <button type="button"
                                                        class="chip-ingrediente-modal"
                                                        :class="{
                                                            'is-active': ingredienteEstaActivo(p, ing.id),
                                                            'is-off': !ingredienteEstaActivo(p, ing.id),
                                                            'is-extra': ing.esExtra
                                                        }"
                                                        @click="alternarIngredientePlato(p, ing.id)">
                                                    <span x-text="ing.icono + ' ' + ing.nombre + (ing.esExtra ? (ingredienteEstaActivo(p, ing.id) ? ' ✓' : '') : (ingredienteEstaActivo(p, ing.id) ? ' ✓' : ' ✕'))"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <p class="configurador-3d-resumen"
                                           x-show="resumenPersonalizacionPlato(p)"
                                           x-text="resumenPersonalizacionPlato(p)"></p>
                                    </div>

                                    <div class="detalle-3d-acciones">
                                        <button type="button"
                                                class="btn btn-confirmar-custom"
                                                x-show="p.disponible"
                                                @click="confirmarPersonalizacionYAgregar(p, $el.closest('dialog.carta-detalle'))">
                                            🛒 Confirmar y agregar al pedido
                                        </button>
                                        <button type="button" class="btn carta-ar btn-ar-accion" @click="abrirAR(p, document.getElementById('mv-modal-' + p.id))">
                                            <span class="carta-boton-texto">📷 Ver en tu mesa (AR)</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!p.modelo_3d && p.imagen"><img :src="p.imagen" :alt="p.nombre" loading="lazy"></template>
                        </dialog>
                    </article>
                </template>
                </div>
            </section>
        </template>
    </main>

    <button type="button" class="barra-carrito" x-show="unidades > 0 && !abierto" @click="abrirPedido()">
        <span x-text="unidades + (unidades === 1 ? t('producto_s') : t('producto_p'))"></span>
        <strong x-text="t('ver_pedido') + money(total)"></strong>
    </button>

    <div class="fondo" x-show="abierto" @click.self="cerrarPedido()">
        <form class="hoja" x-ref="formPedido" role="dialog" aria-modal="true" aria-labelledby="titulo-pedido" @keydown.tab="atraparFocoPedido($event)" @submit.prevent="enviar()" novalidate>
            <div class="pedido-cabecera">
                <h2 id="titulo-pedido" x-ref="tituloPedido" tabindex="-1" x-text="t('tu_pedido')">Tu pedido</h2>
                <button type="button" class="cerrar-pedido" @click="cerrarPedido()" x-text="t('cerrar')">Cerrar</button>
            </div>

            <template x-for="l in lineas" :key="l.id">
                <div class="linea">
                    <span x-text="l.nombre"></span>
                    <div class="cantidad">
                        <button type="button" class="redondo" :aria-label="t('quitar_aria') + l.nombre" @click="quitar(l)">&minus;</button>
                        <span x-text="l.cantidad"></span>
                        <button type="button" class="redondo" :aria-label="t('agregar_aria') + l.nombre" :disabled="l.cantidad >= 99" @click="agregar(l)">+</button>
                    </div>
                    <span x-text="money(l.subtotal)"></span>
                </div>
            </template>

            <div class="linea total">
                <strong x-text="t('total')">Total</strong>
                <strong x-text="money(total)"></strong>
            </div>

            <label class="campo"><span x-text="t('tu_nombre')">Tu nombre</span>
                <input type="text"
                       x-model="form.cliente_nombre"
                       maxlength="120"
                       autocomplete="name"
                       @input="form.cliente_nombre = $event.target.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]/g, '')">
            </label>

            <label class="campo"><span x-text="t('como_lo_quieres')">¿Cómo lo quieres?</span>
                <select x-model="form.tipo">
                    <option x-show="!restaurante?.configuracion || restaurante.configuracion.modalidades.includes('recojo')" value="recojo" x-text="t('opt_recojo')">Para recoger</option>
                    <option x-show="!restaurante?.configuracion || restaurante.configuracion.modalidades.includes('delivery')" value="delivery" x-text="t('opt_delivery')">Delivery</option>
                    <option x-show="!restaurante?.configuracion || restaurante.configuracion.modalidades.includes('mesa')" value="mesa" x-text="t('opt_mesa')">En mesa</option>
                </select>
            </label>

            <label class="campo" x-show="form.tipo === 'mesa'"><span x-text="t('num_mesa')">Número de mesa</span>
                <template x-if="datosMesaNombre">
                    <div class="mesa-qr-bloqueada" style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border:1px solid #deded9;border-radius:8px;background:#eeeee9;font-weight:600;">
                        <span>📍 <span x-text="datosMesaNombre"></span></span>
                        <small style="opacity:0.8;font-weight:500;" x-text="t('mesa_qr_asignada')"></small>
                    </div>
                </template>
                <template x-if="!datosMesaNombre && mesas && mesas.length > 0">
                    <select x-model="form.mesa">
                        <option value="" disabled x-text="t('sel_mesa')">-- Selecciona tu mesa --</option>
                        <template x-for="m in mesas" :key="m.id">
                            <option :value="m.nombre" :disabled="m.ocupada && (!datosMesaNombre || m.nombre !== datosMesaNombre)" x-text="m.nombre + (m.ocupada ? ' · ' + t('mesa_ocupada') : ' · ' + t('mesa_disponible'))"></option>
                        </template>
                    </select>
                </template>
                <template x-if="!datosMesaNombre && (!mesas || mesas.length === 0)">
                    <input type="text" x-model="form.mesa" maxlength="20" placeholder="Ej. Mesa 01">
                </template>
            </label>

            <label class="campo" x-show="form.tipo === 'delivery'"><span x-text="t('dir_entrega')">Dirección de entrega</span>
                <input type="text" x-model="form.direccion" maxlength="255" autocomplete="street-address">
            </label>

            <label class="campo"><span x-text="t('telefono')">Teléfono</span> <span x-show="form.tipo !== 'delivery'" x-text="t('opcional')">(opcional)</span>
                <input type="tel"
                       x-model="form.cliente_telefono"
                       inputmode="numeric"
                       pattern="[0-9]*"
                       maxlength="15"
                       autocomplete="tel"
                       placeholder="Ej. 987654321"
                       @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()"
                       @input="form.cliente_telefono = $event.target.value.replace(/[^0-9]/g, '').slice(0, 15)">
            </label>

            <label class="campo"><span x-text="t('notas_rest')">Notas para el restaurante (opcional)</span>
                <textarea x-model="form.notas" rows="2" maxlength="500"></textarea>
            </label>

            <ul class="errores" x-show="errores.length" role="alert">
                <template x-for="(e, n) in errores" :key="n"><li x-text="e"></li></template>
            </ul>

            <button type="submit" class="btn" :disabled="enviando"
                    x-text="enviando ? t('enviando') : t('enviar_pedido')">Enviar pedido</button>
            <button type="button" class="btn-sec" @click="cerrarPedido()" x-text="t('seguir_viendo')">Seguir viendo la carta</button>
        </form>
    </div>

    <div class="fondo" x-show="pedido" @click.self="pedido = null">
        <div class="hoja">
            <h2 x-text="t('pedido_recibido')">¡Pedido recibido!</h2>
            <p>
                <span x-text="t('pedido_lbl')">Pedido</span> <strong x-text="'#' + (pedido ? pedido.pedido_id : '')"></strong>
                <span x-text="t('a_nombre_de')">a nombre de</span> <strong x-text="nombrePedido"></strong>.
                <span x-text="t('confirmara_pronto')">El restaurante lo confirmará pronto.</span>
            </p>

            <template x-for="(i, n) in (pedido ? pedido.items : [])" :key="n">
                <div class="linea">
                    <span x-text="i.cantidad + ' × ' + i.producto"></span>
                    <span x-text="money(i.subtotal)"></span>
                </div>
            </template>

            <div class="linea total">
                <strong x-text="t('total')">Total</strong>
                <strong x-text="money(pedido ? pedido.total : 0)"></strong>
            </div>

            <a class="btn" :href="whatsapp" target="_blank" rel="noopener" x-show="whatsapp" x-text="t('avisar_whatsapp')">Avisar por WhatsApp</a>
            <button type="button" class="btn-sec" @click="pedido = null" x-text="t('listo')">Listo</button>
        </div>
    </div>

    <div class="fondo" x-show="modalAR" @click.self="modalAR = false" x-cloak>
        <div class="hoja hoja-ar">
            <div>
                <span>Ver plato</span>
                <button type="button" @click="modalAR = false">Cerrar</button>
            </div>

            <h3 x-text="'Proyecta ' + (platoARSeleccionado?.nombre || 'el plato')"></h3>
            <p x-show="mensajeT5SinAR">
                <strong>Este dispositivo no puede abrir la cámara AR.</strong> Puedes girar el plato en 3D o usar otro celular compatible.
            </p>
            <p>
                Escanea este código con la cámara de tu celular para abrir el plato. La vista en tu mesa requiere un dispositivo compatible.
            </p>

            <div>
                <template x-if="platoARSeleccionado">
                    <img :src="'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=0&data=' + encodeURIComponent(urlARParaCelular)"
                         alt="QR de Realidad Aumentada"
                         width="220" height="220">
                </template>
            </div>

            <p>
                El celular necesita conexión a internet y permiso para usar la cámara.
            </p>

            <button type="button" class="btn" @click="modalAR = false">Listo, cerrar</button>
        </div>
    </div>

    <div class="ar-guia-toast" x-show="avisoGuiaAR" x-cloak role="status" aria-live="polite" @click="avisoGuiaAR = false">
        <div>
            <strong>Coloca el plato en tu mesa</strong>
            <small>Mueve el celular despacio. Si no detecta la superficie, apunta cerca del borde de la mesa.</small>
        </div>
    </div>
</div>
</body>
</html>
