<!doctype html>

<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>Tu espacio | Adbana</title><link rel="icon" type="image/svg+xml" href="/images/adbana-logo.svg"><link rel="stylesheet" href="/css/panel.css?v=20261130-pos2"><script src="/js/qrcode-2.0.4.js"></script>@if (is_file(public_path('build/manifest.json')) && array_key_exists('resources/js/panel.js', json_decode(file_get_contents(public_path('build/manifest.json')), true) ?? []))
    @vite('resources/js/panel.js')
@else
    <script src="/js/panel.js?v=20261130-pos2"></script>
    <script defer src="/js/alpine.min.js"></script>
@endif<link rel="stylesheet" href="/css/carga.css?v=20261031d"><link rel="stylesheet" href="/css/operacion.css?v=20261031"><link rel="stylesheet" href="/css/carta-visual.css?v=editor-compacto2"></head>

<body><div x-data="panel" @keydown.tab.window="atraparOperacion($event)" @offline.window="enLinea=false" @online.window="enLinea=true" :data-theme="tema" class="app-root" :class="{'vista-cocina': vistaCocina, 'vista-mesas': tab==='mesas'}" x-cloak @keydown.escape.window="menuAbierto=false;perfilAbierto=false;avisosAbiertos=false;idiomaAbierto=false;cerrarOperacion()">

@include('layouts.carga', ['visible' => 'consultasBackend > 0 && busy && !vistaCocina', 'bloqueante' => 'busy'])



<div class="auth-layout" x-show="!user"><aside class="auth-art"><a class="auth-brand" href="/"><img class="brand-logo" src="/images/adbana-logo.svg" alt="" width="30" height="40"> ADBANA</a><div><span class="eyebrow" x-text="t('auth_eyebrow')">CADA MESA. CADA PEDIDO.</span><h2><span x-text="t('auth_hero_1')">Todo listo para</span><br><span style="color:inherit" x-text="t('auth_hero_2')">un gran servicio</span><span>.</span></h2><p x-text="t('auth_sub')">Tu equipo conectado. Tu operación, bajo control.</p><div class="auth-illustration"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#food"></use></svg><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#chef"></use></svg><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#bag"></use></svg></div></div><small x-text="t('auth_foot')">Hecho para el ritmo de tu restaurante.</small></aside>

<div class="auth-panel-wrap">

<div class="auth-topbar">

    <div class="popover-anchor" @click.outside="idiomaAbierto=false">

        <button type="button" class="lang-trigger" :class="{'is-open':idiomaAbierto}" :aria-label="t('cambiar_idioma')" :aria-expanded="idiomaAbierto" aria-haspopup="listbox" @click="idiomaAbierto=!idiomaAbierto">

            <svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#globe"></use></svg>

            <span class="lang-code-pill" x-text="idiomaActual.corto">ES</span>

            <svg class="lang-chevron" aria-hidden="true"><use href="/images/panel-icons.svg#chevron"></use></svg>

        </button>

        <div class="popover lang-popover" x-show="idiomaAbierto" role="listbox" :aria-label="t('idioma_titulo')">

            <div class="popover-heading"><strong x-text="t('idioma_titulo')">Idioma del sistema</strong><small x-text="t('idioma_subtitulo')">Interfaz global</small></div>

            <div class="lang-list">

                <template x-for="lang in idiomasDisponibles" :key="lang.codigo">

                    <button type="button" class="lang-option" :class="{active:idioma===lang.codigo}" role="option" :aria-selected="idioma===lang.codigo" @click="cambiarIdioma(lang.codigo)">

                        <span class="lang-badge" x-text="lang.corto"></span>

                        <span class="lang-meta"><strong x-text="lang.nombre"></strong><small x-text="lang.region"></small></span>

                        <svg class="lang-check" x-show="idioma===lang.codigo" aria-hidden="true"><use href="/images/panel-icons.svg#check"></use></svg>

                    </button>

                </template>

            </div>

        </div>

    </div>

    <button type="button" class="icon-button" :aria-label="tema==='light'?t('tema_oscuro'):t('tema_claro')" @click="cambiarTema()"><svg class="icon"><use :href="'/images/panel-icons.svg#'+(tema==='light'?'moon':'sun')"></use></svg></button>

</div>

<form class="login card" x-show="!user && authModo==='login'" @submit.prevent="login($event.currentTarget)">

<span class="eyebrow" x-text="t('login_welcome')">BIENVENIDO A ADBANA</span><h1 x-text="registro ? t('login_title_reg') : t('login_title_in')">Tu restaurante, en marcha</h1><p class="muted" x-text="registro ? t('login_sub_reg') : t('login_sub_in')"></p>

<a href="/auth/google/redirect" class="btn-google" role="button">
    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/><path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.34 24 12 24z"/><path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.17 0 9.96 0 12s.45 3.83 1.25 5.42l4.03-3.15z"/><path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.34 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/></svg>
    <span x-text="t('btn_google')">Continuar con Google</span>
</a>

<div class="auth-divider"><span x-text="t('o_separador')">o</span></div>

<label x-show="registro"><span x-text="t('lbl_restaurante')">Nombre del restaurante</span><input x-model="restauranteNombre" :required="registro" maxlength="120"></label><label x-show="registro"><span x-text="t('lbl_tu_nombre')">Tu nombre</span><input x-model="nombre" :required="registro" maxlength="120" @input="nombre = $event.target.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]/g, '')"></label><label><span x-text="t('lbl_correo')">Correo</span><input type="email" name="email" x-model="email" @input="espaciosAcceso=[];espacioAcceso=''" required autocomplete="username"></label><label><span x-text="t('lbl_password')">Contraseña</span><input type="password" name="password" x-model="password" @input="espaciosAcceso=[];espacioAcceso=''" :minlength="registro ? 8 : 1" required autocomplete="current-password"></label>

<label x-show="!registro&&espaciosAcceso.length">Elige tu espacio<select x-model="espacioAcceso" :required="!registro&&espaciosAcceso.length>0"><option value="">Selecciona dónde trabajar</option><template x-for="e in espaciosAcceso" :key="e.id"><option :value="e.id" x-text="e.nombre+' · '+e.descripcion"></option></template></select></label><p class="muted" x-show="!registro">Una entrada para tu restaurante y la administración de Adbana. Solo verás tus accesos autorizados.</p><p class="alert" x-show="error" x-text="error" role="alert"></p><button class="primary wide" :disabled="busy" x-text="registro ? t('btn_crear_rest') : t('btn_ingresar')">Ingresar</button><button type="button" class="wide" @click="registro=!registro;espaciosAcceso=[];espacioAcceso='';error='';aviso=''" x-text="registro ? t('btn_ya_tengo') : t('btn_crear_mi_rest')"></button>

<button type="button" class="wide" @click="authModo='recuperar';resetEmail=email;error='';aviso=''" x-text="t('recuperar')"></button><p class="muted" role="status" x-show="aviso" x-text="aviso"></p>

</form>

<form class="login card" x-show="!user && authModo!=='login'" @submit.prevent="authModo==='recuperar'?recuperarCuenta():restablecerCuenta()">

<h1 x-text="t('recuperar')"></h1><label><span x-text="t('lbl_correo')"></span><input type="email" x-model="resetEmail" required autocomplete="email"></label>

<template x-if="authModo==='restablecer'"><div><label><span x-text="t('nueva_password')"></span><input type="password" x-model="nuevaPassword" required minlength="8" autocomplete="new-password"></label><label><span x-text="t('confirmar_password')"></span><input type="password" x-model="confirmarPassword" required minlength="8" autocomplete="new-password"></label></div></template>

<p class="alert" role="alert" x-show="error" x-text="error"></p><p class="muted" role="status" x-show="aviso" x-text="aviso"></p>

<button class="primary wide" :disabled="busy" x-text="authModo==='recuperar'?t('enviar_enlace'):t('guardar_password')"></button><button type="button" class="wide" @click="authModo='login';error='';aviso=''" x-text="t('volver_login')"></button>

</form></div></div>

<template x-if="user"><div>

<div class="sidebar-backdrop" x-show="menuAbierto" @click="menuAbierto=false"></div>

<aside class="sidebar" :class="{'is-open':menuAbierto}" :aria-label="t('menu_principal')">

    <div class="restaurant-brand"><span class="brand-mark"><img class="brand-logo restaurant-logo" src="/images/adbana-logo.svg" alt="" width="40" height="40"></span><strong x-text="user.restaurante?.nombre || t('mi_restaurante')"></strong><button class="mobile-only icon-button" :aria-label="t('cerrar_menu')" @click="menuAbierto=false"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#close"></use></svg></button></div>

    <div class="workspace-caption" x-text="t('espacio_trabajo')">TU ESPACIO DE TRABAJO</div>

    <nav class="nav" :aria-label="t('secciones')"><template x-for="item in navegacion" :key="item.id"><button :class="{active:tab===item.id}" :aria-current="tab===item.id?'page':null" :disabled="busy" @click="ir(item.id)"><span class="nav-icon"><svg class="icon" aria-hidden="true"><use :href="'/images/panel-icons.svg#'+item.icono"></use></svg></span><span x-text="item.nombre"></span></button></template></nav>

    <div class="sidebar-bottom"><a class="menu-link" :href="'/c/'+user.restaurante?.slug" target="_blank" rel="noopener"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#external"></use></svg><span x-text="t('ver_carta')">Ver carta digital</span></a><button class="sidebar-user" @click="abrirPerfil()"><span class="avatar avatar-logo"><template x-if="user.rol === 'dueno' && logoRestaurante"><img :src="logoRestaurante" alt="Logo del restaurante"></template><span x-show="user.rol !== 'dueno' || !logoRestaurante" x-text="iniciales"></span></span><span><strong x-text="user.name"></strong><small x-text="rolNombre"></small></span><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#chevron"></use></svg></button><small class="powered"><span x-text="t('impulsado_por')">Impulsado por</span> <b>Adbana</b></small></div>

</aside>

<div class="workspace">

<header class="top">

    <button class="icon-button mobile-only" :aria-label="t('abrir_menu')" :aria-expanded="menuAbierto" @click="menuAbierto=true"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#menu"></use></svg></button>

    <div class="top-actions"><span class="today-date" x-text="new Date().toLocaleDateString(locale,{day:'numeric',month:'short',year:'numeric'})"></span><button class="icon-button" :aria-label="t('actualizar_seccion')" :title="t('actualizar')" :disabled="busy" @click="accion(()=>actualizar())" :class="{'is-loading':busy || cargando}"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#refresh"></use></svg></button>

    <div class="popover-anchor" @click.outside="avisosAbiertos=false"><button class="icon-button" :aria-label="t('avisos_titulo')" :aria-expanded="avisosAbiertos" @click="verAvisos()"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#bell"></use></svg><span class="notification-dot" x-show="notificaciones.length"></span></button><div class="popover notifications" x-show="avisosAbiertos"><div class="popover-heading"><strong x-text="t('avisos_titulo')">Avisos operativos</strong><small x-text="t('estado_actual')">Estado actual</small></div><p class="muted" x-show="busy" x-text="t('consultando_op')">Consultando tu operación…</p><p class="empty-copy" x-show="!busy && !notificaciones.length" x-text="t('sin_avisos')">No hay avisos por ahora.</p><template x-for="n in notificaciones" :key="n.id"><button class="notification-item" @click="ir(n.destino)"><svg class="icon"><use :href="'/images/panel-icons.svg#'+n.icono"></use></svg><span><strong x-text="n.titulo"></strong><small x-text="n.texto"></small></span><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#arrow"></use></svg></button></template></div></div>

    <div class="popover-anchor" @click.outside="idiomaAbierto=false">

        <button type="button" class="lang-trigger" :class="{'is-open':idiomaAbierto}" :aria-label="t('cambiar_idioma')" :aria-expanded="idiomaAbierto" aria-haspopup="listbox" @click="idiomaAbierto=!idiomaAbierto;avisosAbiertos=false;perfilAbierto=false">

            <svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#globe"></use></svg>

            <span class="lang-code-pill" x-text="idiomaActual.corto">ES</span>

            <svg class="lang-chevron" aria-hidden="true"><use href="/images/panel-icons.svg#chevron"></use></svg>

        </button>

        <div class="popover lang-popover" x-show="idiomaAbierto" role="listbox" :aria-label="t('idioma_titulo')">

            <div class="popover-heading"><strong x-text="t('idioma_titulo')">Idioma del sistema</strong><small x-text="t('idioma_subtitulo')">Interfaz global</small></div>

            <div class="lang-list">

                <template x-for="lang in idiomasDisponibles" :key="lang.codigo">

                    <button type="button" class="lang-option" :class="{active:idioma===lang.codigo}" role="option" :aria-selected="idioma===lang.codigo" @click="cambiarIdioma(lang.codigo)">

                        <span class="lang-badge" x-text="lang.corto"></span>

                        <span class="lang-meta"><strong x-text="lang.nombre"></strong><small x-text="lang.region"></small></span>

                        <svg class="lang-check" x-show="idioma===lang.codigo" aria-hidden="true"><use href="/images/panel-icons.svg#check"></use></svg>

                    </button>

                </template>

            </div>

        </div>

    </div>

    <button class="icon-button" :aria-label="tema==='light'?t('tema_oscuro'):t('tema_claro')" @click="cambiarTema()"><svg class="icon"><use :href="'/images/panel-icons.svg#'+(tema==='light'?'moon':'sun')"></use></svg></button>

    <div class="popover-anchor" @click.outside="perfilAbierto=false"><button class="profile-trigger" :aria-label="t('abrir_perfil_de')+user.name" :aria-expanded="perfilAbierto" @click="perfilAbierto=!perfilAbierto;avisosAbiertos=false;idiomaAbierto=false"><span class="avatar avatar-logo"><template x-if="user.rol === 'dueno' && logoRestaurante"><img :src="logoRestaurante" alt="Logo del restaurante"></template><span x-show="user.rol !== 'dueno' || !logoRestaurante" x-text="iniciales"></span></span><span class="profile-label"><strong x-text="user.name"></strong><small x-text="rolNombre"></small></span><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#chevron"></use></svg></button><div class="popover profile-popover" x-show="perfilAbierto"><strong x-text="user.name"></strong><small x-text="user.email"></small><button @click="abrirPerfil()"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#user"></use></svg> <span x-text="t('mi_perfil')">Mi perfil</span></button><button @click="logout()" :disabled="busy"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#logout"></use></svg> <span x-text="t('cerrar_sesion')">Cerrar sesión</span></button></div></div></div>

</header>

<main class="shell"><div class="page-heading"><div><div class="breadcrumb"><span x-text="t('mi_restaurante')">Mi restaurante</span> <span>/</span> <span x-text="tituloSeccion"></span></div><h1 x-text="tab==='inicio'?t('hola')+user.name.split(' ')[0]:tituloSeccion"></h1><p class="muted" x-text="tab==='inicio'?t('sub_inicio'):t('sub_general')"></p></div><span class="update-time" x-show="ultimaActualizacion"><span x-text="t('actualizado')">Actualizado</span> <b x-text="ultimaActualizacion"></b></span></div>

<p class="section-loading" x-show="cargando" role="status"><span class="loading-dot"></span><span x-text="t('actualizando_datos')">Actualizando datos de esta sección…</span></p><p class="alert" role="alert" x-show="error" x-text="error"></p>@include('layouts.aviso')



@include('layouts.configuracion-restaurante')

<section x-show="tab==='inicio'" class="dashboard-section">

<div class="dashboard-loading" x-show="(busy || cargando) && !dashboard" role="status" x-text="t('dash_cargando')">Preparando el resumen de tu restaurante…</div><template x-if="dashboard"><div>

    <div class="stats-grid">

        <article class="stat-card"><span class="stat-icon red"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#wallet"></use></svg></span><span x-text="t('stat_ventas_hoy')">Ventas cobradas hoy</span><strong x-text="money(dashboard.ventas_hoy)"></strong><small x-text="dashboard.cobrados_hoy+' '+(dashboard.cobrados_hoy===1?t('cobro_reg'):t('cobros_reg'))"></small></article>

        <article class="stat-card"><span class="stat-icon blue"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#bag"></use></svg></span><span x-text="t('stat_pedidos_hoy')">Pedidos del día</span><strong x-text="dashboard.pedidos_hoy"></strong><small x-text="t('registrados_hoy')">Registrados hoy</small></article>

        <article class="stat-card"><span class="stat-icon orange"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#chef"></use></svg></span><span x-text="t('stat_en_operacion')">En operación</span><strong x-text="dashboard.abiertos"></strong><small x-text="t('pedidos_sin_fin')">Pedidos sin finalizar</small></article>

        <article class="stat-card"><span class="stat-icon purple"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#chart"></use></svg></span><span x-text="t('stat_ticket')">Ticket promedio</span><strong x-text="money(dashboard.ticket_promedio)"></strong><small x-text="t('por_pedido_cobrado')">Por pedido cobrado hoy</small></article>

    </div>

    <div class="dashboard-grid"><article class="card sales-chart"><div class="card-heading"><div><h2 x-text="t('chart_titulo')">Así van tus ventas</h2><p class="muted" x-text="t('chart_sub')">Cobros de los últimos 7 días</p></div><span class="range-chip" x-text="t('ultimos_7_dias')">Últimos 7 días</span></div><strong class="chart-total" x-text="money(dashboard.ventas_semana)"></strong><div class="chart-container"><svg viewBox="0 0 610 195" role="img" :aria-label="t('chart_aria')"><defs><linearGradient id="sales-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#ee493b" stop-opacity=".25"/><stop offset="100%" stop-color="#ee493b" stop-opacity="0"/></linearGradient></defs><path d="M35 30H575 M35 72H575 M35 113H575 M35 155H575" class="chart-grid"/><path :d="grafico.area" fill="url(#sales-fill)"/><polyline :points="grafico.linea" fill="none" stroke="#ef4b3e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><g><circle :cx="grafico.puntos[0]?.x || 0" :cy="grafico.puntos[0]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[0] ? grafico.puntos[0].fecha+': '+money(grafico.puntos[0].valor) : ''"></title></circle><text x="35" y="184" text-anchor="middle" x-text="dashboard.serie[0] ? fechaCorta(dashboard.serie[0].fecha) : ''"></text></g><g><circle :cx="grafico.puntos[1]?.x || 0" :cy="grafico.puntos[1]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[1] ? grafico.puntos[1].fecha+': '+money(grafico.puntos[1].valor) : ''"></title></circle><text x="125" y="184" text-anchor="middle" x-text="dashboard.serie[1] ? fechaCorta(dashboard.serie[1].fecha) : ''"></text></g><g><circle :cx="grafico.puntos[2]?.x || 0" :cy="grafico.puntos[2]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[2] ? grafico.puntos[2].fecha+': '+money(grafico.puntos[2].valor) : ''"></title></circle><text x="215" y="184" text-anchor="middle" x-text="dashboard.serie[2] ? fechaCorta(dashboard.serie[2].fecha) : ''"></text></g><g><circle :cx="grafico.puntos[3]?.x || 0" :cy="grafico.puntos[3]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[3] ? grafico.puntos[3].fecha+': '+money(grafico.puntos[3].valor) : ''"></title></circle><text x="305" y="184" text-anchor="middle" x-text="dashboard.serie[3] ? fechaCorta(dashboard.serie[3].fecha) : ''"></text></g><g><circle :cx="grafico.puntos[4]?.x || 0" :cy="grafico.puntos[4]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[4] ? grafico.puntos[4].fecha+': '+money(grafico.puntos[4].valor) : ''"></title></circle><text x="395" y="184" text-anchor="middle" x-text="dashboard.serie[4] ? fechaCorta(dashboard.serie[4].fecha) : ''"></text></g><g><circle :cx="grafico.puntos[5]?.x || 0" :cy="grafico.puntos[5]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[5] ? grafico.puntos[5].fecha+': '+money(grafico.puntos[5].valor) : ''"></title></circle><text x="485" y="184" text-anchor="middle" x-text="dashboard.serie[5] ? fechaCorta(dashboard.serie[5].fecha) : ''"></text></g><g><circle :cx="grafico.puntos[6]?.x || 0" :cy="grafico.puntos[6]?.y || 155" r="4" fill="#ef4b3e" stroke="var(--card)" stroke-width="2"><title x-text="grafico.puntos[6] ? grafico.puntos[6].fecha+': '+money(grafico.puntos[6].valor) : ''"></title></circle><text x="575" y="184" text-anchor="middle" x-text="dashboard.serie[6] ? fechaCorta(dashboard.serie[6].fecha) : ''"></text></g></svg><p class="chart-empty" x-show="!grafico.hayVentas" x-text="t('chart_vacio')">Aquí verás tus ventas cuando registres el primer cobro.</p></div></article>

    <article class="card top-products"><div class="card-heading"><div><h2 x-text="t('fav_titulo')">Los favoritos</h2><p class="muted" x-text="t('fav_sub')">Productos más vendidos · 7 días</p></div><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#food"></use></svg></div><div class="empty-state compact" x-show="!dashboard.top.length"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#bag"></use></svg><h3 x-text="t('fav_vacio_h')">Tu próximo favorito está por llegar</h3><p x-text="t('fav_vacio_p')">Los productos aparecerán aquí al registrar ventas.</p></div><template x-for="(p,i) in dashboard.top" :key="p.nombre"><div class="rank-item"><span class="rank-number" x-text="String(i+1).padStart(2,'0')"></span><div><strong x-text="p.nombre"></strong><small x-text="p.cantidad+' '+(Number(p.cantidad)===1?t('unidad'):t('unidades'))"></small><div class="rank-track"><span :style="'width:'+Math.max(4,Number(p.cantidad)/Number(dashboard.top[0].cantidad)*100)+'%'"></span></div></div><b x-text="money(p.ventas)"></b></div></template></article>

    <article class="card recent-orders"><div class="card-heading"><div><h2 x-text="t('recientes_titulo')">Últimos pedidos</h2><p class="muted" x-text="t('recientes_sub')">Lo más reciente de tu restaurante</p></div><button class="text-button" @click="ir('pedidos')"><span x-text="t('ver_pedidos')">Ver pedidos</span> <svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#arrow"></use></svg></button></div><div class="table-scroll"><table><thead><tr><th x-text="t('th_pedido')">Pedido</th><th x-text="t('th_cliente')">Cliente</th><th x-text="t('th_atencion')">Atención</th><th x-text="t('th_estado')">Estado</th><th x-text="t('th_total')">Total</th></tr></thead><tbody><template x-for="p in dashboard.recientes" :key="p.id"><tr><td><b x-text="'#'+p.id"></b></td><td x-text="p.cliente_nombre"></td><td x-text="nombreTipo(p.tipo)"></td><td><span class="pill" :data-status="p.estado" x-text="nombreEstado(p.estado)"></span><small x-show="p.cobrado_at" class="paid-label" x-text="t('pagado')">Pagado</small></td><td><strong x-text="money(p.total)"></strong></td></tr></template></tbody></table><p class="empty-copy" x-show="!dashboard.recientes.length" x-text="t('recientes_vacio')">Todo listo para tu primer pedido.</p></div></article>

    <article class="service-card"><span class="stat-icon"><img class="brand-logo" src="/images/adbana-logo.svg" alt="" width="30" height="40"></span><h2><span x-text="t('cta_h1')">El próximo gran servicio</span><br><span x-text="t('cta_h2')">empieza aquí.</span></h2><p><span x-text="t('cta_p1')">Tu carta, tu equipo y tus pedidos.</span><br><span x-text="t('cta_p2')">Un solo espacio para trabajar mejor.</span></p><button @click="ir('venta')"><span x-text="t('cta_btn')">Comenzar una venta</span> <svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#arrow"></use></svg></button><div class="service-orbit" aria-hidden="true"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#food"></use></svg></div></article></div>

</div></template></section>

<section x-show="tab==='perfil'" class="profile-layout"><article class="card profile-summary"><input type="file" x-ref="logoInput" accept="image/jpeg,image/png,image/webp" hidden @change="seleccionarLogo($event)">
<button type="button" class="avatar large avatar-logo logo-selector" x-show="user.rol === 'dueno'" @click="$refs.logoInput.click()" aria-label="Cambiar logo del restaurante" title="Cambiar logo del restaurante"><template x-if="user.rol === 'dueno' && logoRestaurante"><img :src="logoRestaurante" alt="Logo del restaurante"></template><span x-show="user.rol !== 'dueno' || !logoRestaurante" x-text="iniciales"></span></button>
<span class="avatar large" x-show="user.rol !== 'dueno'" x-text="iniciales"></span>
<button type="button" class="logo-selector-text" x-show="user.rol === 'dueno'" @click="$refs.logoInput.click()" x-text="logoRestaurante ? 'Cambiar logo' : 'Añadir logo'"></button>
<p class="logo-error" x-show="logoError && !logoEditor" x-text="logoError" role="alert"></p>
<dialog class="logo-dialog" x-ref="logoDialog" @cancel.prevent="cerrarLogo()" @click.self="cerrarLogo()">
    <template x-if="logoEditor"><div>
        <h2>Ajustar logo</h2><p class="muted">Centra la imagen dentro del círculo.</p>
        <canvas x-ref="logoCanvas" width="512" height="512" class="logo-preview" aria-label="Vista previa del logo"></canvas>
        <label>Acercar<input type="range" min="1" max="3" step="0.05" x-model="logoEditor.zoom" @input="dibujarLogo()"></label>
        <label>Posición horizontal<input type="range" min="-100" max="100" step="1" x-model="logoEditor.x" @input="dibujarLogo()"></label>
        <label>Posición vertical<input type="range" min="-100" max="100" step="1" x-model="logoEditor.y" @input="dibujarLogo()"></label>
        <p class="logo-error" x-show="logoError" x-text="logoError" role="alert"></p>
        <div class="logo-actions"><button type="button" @click="cerrarLogo()" :disabled="logoGuardando">Cancelar</button><button type="button" class="primary" @click="guardarLogo()" :disabled="logoGuardando" x-text="logoGuardando ? 'Guardando…' : 'Guardar logo'"></button></div>
    </div></template>
</dialog><h2 x-text="user.name"></h2><span class="pill" x-text="rolNombre"></span><p class="muted" x-text="user.restaurante?.nombre"></p><div class="sep"></div><p><span x-text="t('perfil_desc1')">Un perfil para tu trabajo diario.</span><br><span x-text="t('perfil_desc2')">Tu rol lo administra el restaurante.</span></p></article><form class="card" @submit.prevent="guardarPerfil()"><h2 x-text="t('tu_info')">Tu información</h2><p class="muted" x-text="t('manten_datos')">Mantén tus datos al día.</p><label><span x-text="t('lbl_nombre')">Nombre</span><input x-model="perfil.name" maxlength="120" autocomplete="name" required @input="perfil.name = $event.target.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]/g, '')"></label><label><span x-text="t('lbl_correo')">Correo</span><input type="email" x-model="perfil.email" autocomplete="email" required></label><div class="sep"></div><h3 x-text="t('seguridad_cuenta')">Seguridad de tu cuenta</h3><p class="muted" x-text="t('seguridad_desc')">Para cambiar el correo o la contraseña, confirma tu contraseña actual.</p><label><span x-text="t('lbl_pass_actual')">Contraseña actual</span><input type="password" x-model="perfil.current_password" autocomplete="current-password"></label><div class="form-grid"><label><span x-text="t('lbl_pass_nueva')">Nueva contraseña</span><input type="password" x-model="perfil.password" minlength="8" autocomplete="new-password"></label><label><span x-text="t('lbl_pass_conf')">Confirmar nueva contraseña</span><input type="password" x-model="perfil.password_confirmation" minlength="8" autocomplete="new-password"></label></div><button class="primary" :disabled="cargando || (busy)" x-text="t('btn_guardar_cambios')">Guardar cambios</button></form></section>

<section x-show="tab==='venta'" class="cols pos-layout">

<div class="card catalog-card">

    <div class="pos-head">

        <div class="pos-head-copy"><h2 x-text="t('pos_titulo')">Punto de venta</h2><p>Elige por categoría, revisa el stock y arma el pedido.</p></div>

        <div class="pos-head-actions" x-show="user.permisos.productos">
            <button type="button" class="pos-new-product" @click="abrirPosNuevoProducto()"><svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#box"></use></svg><span>+ Nuevo plato rápido</span></button>
        </div>

    </div>

    <form class="pos-search" role="search" @submit.prevent="pagina=1;accion(()=>actualizar())"><svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#search"></use></svg><input :aria-label="t('pos_buscar_aria')" x-model="q" :placeholder="t('pos_buscar_ph')" autocomplete="off"><button type="button" class="pos-search-clear" x-show="q" @click="q='';pagina=1;accion(()=>actualizar())" aria-label="Limpiar búsqueda">×</button><button type="submit" class="pos-search-submit" x-text="t('btn_buscar')">Buscar</button></form>

    <div class="pos-cats" role="tablist" aria-label="Categorías"><button type="button" class="pos-cat" role="tab" :aria-selected="!categoriaActiva" :class="{'is-active': !categoriaActiva}" @click="filtrarCategoria(null)">Todas</button><template x-for="c in categorias" :key="c.id"><button type="button" class="pos-cat" role="tab" :aria-selected="categoriaActiva===c.id" :class="{'is-active': categoriaActiva===c.id}" @click="filtrarCategoria(c.id)" x-text="c.nombre"></button></template></div>

    <div class="empty-state" x-show="!productos.length"><svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#food"></use></svg><h3 x-text="t('pos_vacio_h')">Tu carta empieza aquí</h3><p x-text="t('pos_vacio_p')">No hay productos para mostrar con esta búsqueda.</p><button class="primary" x-show="user.permisos.productos" @click="abrirPosNuevoProducto()" x-text="t('btn_agregar_prod')">Agregar productos</button></div>

    <div class="grid product-grid"><template x-for="p in productos" :key="p.id"><div class="pos-product-wrap"><button type="button" class="product" :class="{'is-in-cart': carrito[p.id], 'is-out': (p.stock_disponible ?? p.stock) < 1}" :disabled="cargando || (busy || !p.activo || (p.stock_disponible ?? p.stock)<1)" @click="agregar(p)" :title="p.nombre"><span class="product-visual"><template x-if="p.imagen"><img :src="p.imagen" alt="" loading="lazy"></template><span x-show="!p.imagen"><svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#food"></use></svg></span><span class="product-low" x-show="(p.stock_disponible ?? p.stock) < 10 && (p.stock_disponible ?? p.stock) > 0" x-text="'Quedan ' + (p.stock_disponible ?? p.stock)"></span><span class="product-out-badge" x-show="(p.stock_disponible ?? p.stock) < 1">Agotado</span><span class="product-add" x-show="!carrito[p.id] && (p.stock_disponible ?? p.stock) >= 1" aria-hidden="true">+</span><span class="product-qty" x-show="carrito[p.id]" x-text="carrito[p.id]?.cantidad" aria-hidden="true"></span></span><strong x-text="p.nombre"></strong><span class="product-price" x-text="money(p.precio)"></span><small class="product-stock" :class="{'is-low': (p.stock_disponible ?? p.stock) < 10}" x-text="p.activo ? t('stock_lbl')+(p.stock_disponible ?? p.stock) : t('inactivo')"></small></button><button type="button" class="pos-quick-stock-btn" x-show="user.permisos.stock && (!p.receta || !p.receta.length)" :class="{'is-urgent': (p.stock_disponible ?? p.stock) < 10}" :disabled="cargando || busy" @click.stop="abrirRecargaStockPos(p, $event)" title="Recargar stock rápido">+ Stock</button></div></template></div>

    <div class="row"><button :disabled="cargando || (pagina<=1 || busy)" @click="pagina--;accion(()=>actualizar())" x-text="t('btn_anterior')">Anterior</button><small x-text="pagina+' / '+ultima"></small><button :disabled="cargando || (pagina>=ultima || busy)" @click="pagina++;accion(()=>actualizar())" x-text="t('btn_siguiente')">Siguiente</button></div>

</div>

<div class="card cart-card">

    <div class="card-heading"><div><h2 x-text="t('pedido_actual')">Pedido actual</h2><p class="pos-cart-hint">Revisa cantidades antes de cobrar.</p></div><span class="count-chip" x-text="lineas.length+' '+t('productos_count')"></span></div>

    <div class="pos-cart-empty" x-show="!lineas.length"><svg class="icon" aria-hidden="true"><use href="/images/panel-icons.svg#bag"></use></svg><p x-text="t('pos_sel_prod')">Selecciona productos para comenzar.</p></div>

    <div class="pos-lines" x-show="lineas.length"><template x-for="p in lineas" :key="p.id"><div class="pos-line"><div class="pos-line-copy"><strong x-text="p.nombre"></strong><small x-text="money(p.precio)+' c/u'"></small></div><div class="pos-stepper"><button type="button" :disabled="cargando || busy" @click="quitar(p)" :aria-label="t('quitar_aria')+(p.nombre||'')">−</button><span x-text="p.cantidad"></span><button type="button" :disabled="cargando || busy || p.cantidad >= Math.min(p.stock_disponible ?? p.stock, 100)" @click="agregar(p)" :aria-label="t('agregar_aria')+(p.nombre||'')">+</button></div><strong class="pos-line-total" x-text="money(p.precio*p.cantidad)"></strong></div></template><button type="button" class="pos-clear" @click="vaciarCarrito()">Vaciar pedido</button></div>

    <div class="sep"></div><div class="pos-total"><span x-text="t('th_total')">Total</span><strong x-text="money(total)"></strong></div>

<label><span x-text="t('th_cliente')">Cliente</span><input x-model="cliente" maxlength="120" :disabled="cargando || (busy)" @input="cliente = $event.target.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]/g, '')"></label><label><span x-text="t('th_atencion')">Atención</span><select x-model="tipo" :disabled="cargando || (busy)"><option x-show="modalidades.includes('recojo')" value="recojo" x-text="t('tipo_recojo')">Mostrador / para llevar</option><option x-show="modalidades.includes('mesa')" value="mesa" x-text="t('tipo_mesa')">En mesa</option><option x-show="modalidades.includes('delivery')" value="delivery" x-text="t('tipo_delivery')">Delivery</option></select></label>

<div class="pos-mesa-picker" x-show="tipo==='mesa'">
    <div class="pos-mesa-head">
        <span x-text="t('lbl_mesa')">Mesa</span>
        <button type="button" class="pos-mesa-toggle" x-show="posMesasLista.length" @click="posMesaManual = !posMesaManual" x-text="posMesaManual ? 'Elegir de la lista' : 'Escribir otra'"></button>
    </div>
    <div class="pos-mesa-chips" x-show="posMesasLista.length && !posMesaManual">
        <template x-for="m in posMesasLista" :key="m.mesa">
            <button type="button" class="pos-mesa-chip" :class="{'is-selected': mesa === m.mesa, 'is-free': m.estado === 'disponible', 'is-busy': m.estado !== 'disponible'}" :disabled="cargando || busy" @click="mesa = m.mesa">
                <span class="pos-mesa-dot" aria-hidden="true"></span>
                <strong x-text="/^mesa\b/i.test(m.mesa) ? m.mesa : 'Mesa ' + m.mesa"></strong>
                <small x-text="m.estado === 'disponible' ? 'Libre' : 'Ocupada'"></small>
            </button>
        </template>
    </div>
    <input x-show="!posMesasLista.length || posMesaManual" x-model="mesa" maxlength="20" placeholder="Ej. Mesa 1" :disabled="cargando || (busy)">
</div>

<label x-show="tipo==='delivery'"><span x-text="t('lbl_direccion')">Dirección</span><input x-model="direccion" maxlength="255" :disabled="cargando || (busy)"></label><label x-show="tipo==='delivery'"><span x-text="t('lbl_telefono')">Teléfono</span><input type="tel" inputmode="numeric" pattern="[0-9]*" x-model="telefono" maxlength="15" :disabled="cargando || (busy)" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="telefono = $event.target.value.replace(/[^0-9]/g, '').slice(0, 15)"></label><label><span x-text="t('lbl_notas')">Notas</span><textarea x-model="notas" maxlength="500" :disabled="cargando || (busy)"></textarea></label>

    <div class="pos-quick-pay" x-show="user.permisos.caja && caja && lineas.length">
        <span class="pos-quick-pay-label">Cobro rápido</span>
        <div class="pos-pay-methods" role="radiogroup" aria-label="Medio de pago">
            <button type="button" class="pos-pay-method" :class="{'is-active': posMedioPago==='efectivo'}" @click="posMedioPago='efectivo'">💵 Efectivo</button>
            <button type="button" class="pos-pay-method" :class="{'is-active': posMedioPago==='yape'}" @click="posMedioPago='yape'">📱 Yape</button>
            <button type="button" class="pos-pay-method" :class="{'is-active': posMedioPago==='plin'}" @click="posMedioPago='plin'">📱 Plin</button>
            <button type="button" class="pos-pay-method" :class="{'is-active': posMedioPago==='tarjeta'}" @click="posMedioPago='tarjeta'">💳 Tarjeta</button>
        </div>
        <div class="pos-cash-calc" x-show="posMedioPago==='efectivo'">
            <div class="pos-cash-row">
                <label class="pos-cash-input-wrap">
                    <span>Paga con (S/)</span>
                    <input type="number" min="0" step=".01" x-model="posPagaCon" :placeholder="total.toFixed(2)" :disabled="cargando || busy" @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()">
                </label>
                <div class="pos-cash-change" :class="{'has-change': posVuelto > 0}">
                    <span>Vuelto</span>
                    <strong x-text="money(posVuelto)"></strong>
                </div>
            </div>
            <div class="pos-cash-presets">
                <button type="button" @click="posPagaCon = total.toFixed(2)">Exacto</button>
                <button type="button" x-show="total <= 20" @click="posPagaCon = '20.00'">S/ 20</button>
                <button type="button" x-show="total <= 50" @click="posPagaCon = '50.00'">S/ 50</button>
                <button type="button" x-show="total <= 100" @click="posPagaCon = '100.00'">S/ 100</button>
                <button type="button" x-show="total <= 200" @click="posPagaCon = '200.00'">S/ 200</button>
            </div>
        </div>
    </div>

    <div class="pos-caja-alert" x-show="user.permisos.caja && !caja"><span x-text="t('aviso_abrir_caja')">Abre tu turno en «Mi caja» para cobrar.</span><button type="button" @click="ir('caja')">Abrir caja</button></div>

    <button x-show="user.permisos.caja" class="primary wide pos-pay" :disabled="cargando || (busy || !lineas.length || !caja || (posMedioPago==='efectivo' && posPagaCon !== '' && Number(posPagaCon) < total))" @click="guardarVenta(true)"><span x-text="t('btn_reg_cobrar')">Registrar y cobrar</span><strong x-text="money(total)"></strong></button><button class="wide" :disabled="cargando || (busy || !lineas.length)" @click="guardarVenta(false)" x-text="t('btn_enviar_cocina')">Enviar pedido a cocina</button>

</div>

</section>



@include('layouts.cocina')
<section x-show="['pedidos','cocina'].includes(tab) && !vistaCocina"><div class="row" x-show="!soloCocina"><label>Vista<select x-model="verHistorialPedidos" @change="paginaPedidos=1;accion(()=>actualizar())"><option :value="false">Pedidos abiertos</option><option :value="true">Historial completo</option></select></label></div><h1 x-text="!soloCocina && verHistorialPedidos?t('historial_pedidos'):t('nav_pedidos')"></h1><p class="muted" x-text="t('pedidos_sub')">Se actualizan cada 15 segundos. Cobro y entrega se registran por separado.</p><div class="empty-state" x-show="!error && !cargando && !busy && !pedidosVisibles.length"><svg class="icon " aria-hidden="true"><use href="/images/panel-icons.svg#check"></use></svg><h3 x-text="t('todo_al_dia')">Todo al día</h3><p x-text="t('no_pedidos_vista')">No hay pedidos que coincidan con esta vista.</p></div><div class="grid orders-grid"><template x-for="p in pedidosVisibles" :key="p.id"><article class="card order kitchen-ticket" :data-stage="p.estado"><div class="row"><h2 x-text="'#'+p.id"></h2><span class="pill" :data-status="p.estado" x-text="nombreEstado(p.estado)"></span></div><strong x-text="p.cliente_nombre"></strong><p x-text="destinoCocina(p)"></p><div class="kitchen-ticket-meta"><span x-text="t('pedido_num') + p.id"></span><time :datetime="p.created_at" :title="new Date(p.created_at).toLocaleString(locale)" x-text="esperaCocina(p, relojCocina)"></time></div><ul class="kitchen-items"><template x-for="d in p.detalles" :key="d.id"><li><strong class="kitchen-quantity" x-text="d.cantidad"></strong><span x-text="d.nombre_producto"></span></li></template></ul><p x-show="p.notas" x-text="p.notas"></p><p x-show="p.direccion" x-text="p.direccion"></p><strong x-show="user.permisos.caja" x-text="'Total: '+money(p.total)+' · Pendiente: '+money(p.saldo_pendiente ?? p.total)"></strong><p class="pill" x-show="p.cobrado_at" x-text="t('pagado_indep')">Pagado · entrega independiente</p><button class="primary wide kitchen-action" x-show="siguiente(p)" :disabled="cargando || (busy)" @click="estado(p,siguiente(p))" x-text="etiquetaSiguiente(p)"></button><button class="wide" x-show="user.permisos.caja && p.estado!=='cancelado' && !p.cobrado_at" :disabled="cargando || (busy || !caja)" @click="prepararCobro(p)" x-text="t('btn_cobrar_pedido')">Cobrar pedido</button><button class="wide" x-show="user.permisos.cancelar && p.estado!=='cancelado' && !p.cobrado_at && !Number(p.pagado)" :disabled="cargando || (busy)" @click="estado(p,'cancelado')" x-text="t('btn_cancelar_pedido')">Cancelar pedido</button></article></template></div></section>



<section x-show="tab==='mesas'" class="table-service" aria-label="Servicio de mesas">
    <header class="table-service-heading">
        <div><h1>Mesas</h1><p>Entregas, cuentas y disponibilidad.</p></div>
        <button x-show="user?.rol==='dueno'" @click="ir('configuracion')">Administrar mesas y QR</button>
    </header>
    <template x-for="[estado, titulo, color] in [['pendiente','Pendientes de pago','#dc143c'],['listo','Listas para entregar','#9225a8'],['preparando','En preparación','#2563eb'],['ocupada','Ocupadas','#64748b'],['disponible','Disponibles','#16a34a']]" :key="estado">
        <section class="table-service-group" x-show="mesasResumen.some(m=>m.estado===estado) && !(estado=== 'preparando' && ['mozo','mozo_cajero'].includes(user?.rol))" :style="{'--table-accent':color}" :aria-label="titulo">
            <header class="table-group-heading"><h2><span class="table-status-dot" aria-hidden="true"></span><span x-text="titulo"></span></h2><span class="table-group-count" x-text="mesasResumen.filter(m=>m.estado===estado).length"></span></header>
            <div class="table-service-grid">
                <template x-for="m in mesasResumen.filter(m=>m.estado===estado).sort((a,b)=>(a.primero_listo ?? 0)-(b.primero_listo ?? 0))" :key="m.mesa">
                    <article class="table-service-card" :data-state="m.estado">
                        <header><h3 x-text="/^mesa\b/i.test(m.mesa)?m.mesa:'Mesa '+m.mesa"></h3></header>
                        <div class="table-balance" x-show="Number(m.pendiente)>0"><span>Saldo pendiente</span><strong x-text="money(m.pendiente)"></strong></div>
                        <footer class="table-card-actions">
                            <button type="button" class="table-main-action" x-show="m.estado==='listo' && m.primero_listo && user?.permisos.pedidos" @click="entregarPedidoMesa({id:m.primero_listo,estado:'listo'})" :disabled="busy||cargando" x-text="t('registrar_entrega')"></button>
                            <button type="button" class="table-main-action" x-show="m.estado==='pendiente' && m.id && Number(m.pendiente)>0 && user?.permisos.caja && caja" @click="verCuenta(m.id, 1, true)" :disabled="busy||cargando">Registrar pago</button>
                            <button class="table-account-action" x-show="m.id && !(m.estado=== 'preparando' && ['mozo','mozo_cajero'].includes(user?.rol))" @click="verCuenta(m.id)" :disabled="busy||cargando">Ver cuenta</button>
                            <button class="table-account-action" x-show="!m.id" @click="ocuparMesa(m)" :disabled="busy||cargando">Marcar ocupada</button>
                        </footer>
                    </article>
                </template>
            </div>
        </section>
    </template>
</section>



<section x-show="tab==='caja'" class="cols"><div class="card"><h1 x-text="t('caja_titulo')">Mi turno de caja</h1><p class="muted" x-text="t('caja_sub')">Los cobros quedan a tu nombre. El efectivo permanece bajo tu responsabilidad hasta rendirlo; cerrar el turno no transfiere dinero a otro cajero.</p><form x-show="!caja && !cargando" @submit.prevent="abrirCaja()"><label><span x-text="t('efectivo_inicial')">Efectivo inicial (S/)</span><input type="number" min="0" step=".01" x-model="inicial" required @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><button class="primary" :disabled="cargando || (busy)" x-text="t('btn_abrir_caja')">Abrir caja</button></form>

<template x-if="caja"><div><p x-text="t('turno_num')+caja.id+' · '+t('abierto_lbl')+' '+new Date(caja.created_at).toLocaleString(locale)"></p><div class="row"><span x-text="t('fondo_inicial')">Fondo inicial</span><strong x-text="money(caja.saldo_inicial)"></strong></div><template x-for="(valor,medio) in resumen?.ventas_por_medio || {}" :key="medio"><div class="row"><span x-text="t('ventas_medio')+medio"></span><strong x-text="money(valor)"></strong></div></template><div class="row"><span x-text="t('entradas')">Entradas</span><span x-text="money(resumen?.entradas)"></span></div><div class="row"><span x-text="t('salidas')">Salidas</span><span x-text="money(resumen?.salidas)"></span></div><div class="row"><strong x-text="t('efectivo_esperado')">Efectivo esperado</strong><strong x-text="money(resumen?.efectivo_esperado)"></strong></div><form @submit.prevent="cerrarCaja()"><label><span x-text="t('efectivo_contado')">Efectivo contado (S/)</span><input type="number" min="0" step=".01" x-model="contado" required @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><button class="primary" :disabled="cargando || (busy)" x-text="t('btn_cerrar_caja')">Cerrar y registrar diferencia</button></form></div></template>

<template x-if="cierre"><div class="alert success"><h2 x-text="t('turno_cerrado')">Turno cerrado</h2><p x-text="t('esperado_lbl')+money(cierre.efectivo_esperado)"></p><p x-text="t('contado_lbl')+money(cierre.efectivo_contado)"></p><strong x-text="t('diferencia_lbl')+money(cierre.diferencia)"></strong></div></template></div>

<form class="card" x-show="caja" @submit.prevent="moverCaja()"><h2 x-text="t('mov_efectivo')">Movimiento de efectivo</h2><label><span x-text="t('lbl_tipo')">Tipo</span><select x-model="movimiento.tipo"><option value="entrada" x-text="t('opt_entrada')">Entrada</option><option value="salida" x-text="t('opt_salida')">Salida</option></select></label><label><span x-text="t('lbl_monto')">Monto</span><input type="number" min=".01" step=".01" x-model="movimiento.monto" required @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><label><span x-text="t('lbl_motivo')">Motivo</span><input x-model="movimiento.motivo" maxlength="255" required></label><button class="primary" :disabled="cargando || (busy)" x-text="t('btn_reg_mov')">Registrar movimiento</button><p class="muted" x-text="t('mov_nota')">Los movimientos de efectivo y los gastos contables se registran por separado.</p></form></section>



<div>

<section x-show="tab==='productos' && (user.permisos.productos || user.permisos.stock)" class="cols"><div class="card"><h1 x-text="t('prod_titulo')">Productos</h1><form x-show="user.permisos.productos" @submit.prevent="guardarProducto()"><label><span x-text="t('lbl_nombre')">Nombre</span><input x-model="producto.nombre" maxlength="150" required></label><label>Descripción<textarea x-model="producto.descripcion" maxlength="1000"></textarea></label><label>Foto del producto (enlace HTTPS o ruta local)<input x-model="producto.imagen" maxlength="255" placeholder="https://…/plato.webp"></label><label>Modelo 3D (archivo .glb)<input x-model="producto.modelo_3d" maxlength="255" placeholder="https://…/plato.glb"></label><p class="muted">Usa imágenes y modelos de tu plato con autorización. Se descargan cuando el cliente abre la carta o el visor.</p><div class="row"><label><span x-text="t('lbl_precio_venta')">Precio de venta</span><input type="number" min="0" step=".01" x-model="producto.precio" required @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><label><span x-text="t('lbl_costo')">Costo</span><input type="number" min="0" step=".01" x-model="producto.costo" required @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label></div><label><span x-text="t('lbl_categoria')">Categoría</span><select x-model="producto.categoria_id"><option value="" x-text="t('sin_categoria')">Sin categoría</option><template x-for="c in categorias" :key="c.id"><option :value="c.id" x-text="c.nombre"></option></template></select></label><p class="muted">Puedes vincular presentaciones con una receta: una caja puede consumir 12 botellas del mismo inventario. Usa cantidades enteras de la unidad base elegida. Con receta, el costo de venta se calcula a partir de sus insumos.</p><label x-show="!producto.id"><span x-text="t('lbl_stock_inicial')">Stock inicial</span><input type="number" min="0" step="1" inputmode="numeric" x-model="producto.stock" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="producto.stock = $event.target.value.replace(/[^0-9]/g, '')"></label><label><span x-text="t('lbl_stock_min')">Stock mínimo</span><input type="number" min="0" step="1" inputmode="numeric" x-model="producto.stock_minimo" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="producto.stock_minimo = $event.target.value.replace(/[^0-9]/g, '')"></label><label>Unidad base<input x-model="producto.unidad" maxlength="20" placeholder="unidad, porción, botella"></label><label><input type="checkbox" x-model="producto.requiere_cocina" style="width:auto">Requiere preparación en cocina</label><label><input type="checkbox" x-model="producto.es_insumo" style="width:auto">Insumo: no se ofrece directamente al cliente</label><label><input type="checkbox" x-model="producto.activo" style="width:auto"> <span x-text="t('lbl_disp_venta')">Disponible para venta</span></label><button class="primary" :disabled="cargando || (busy)" x-text="t('btn_guardar_prod')">Guardar producto</button></form><div class="sep"></div><template x-for="p in productos" :key="p.id"><div class="row"><span x-text="p.nombre+' · '+money(p.precio)+' · '+t('stock_min_inline')+(p.stock_disponible ?? p.stock)"></span><button x-show="user.permisos.productos" @click="editar(p)" x-text="t('btn_editar')">Editar</button><button x-show="user.permisos.productos && !p.es_insumo" @click="editarReceta(p)">Receta / presentación</button></div></template><div class="actions"><button :disabled="cargando || (pagina<=1 || busy)" @click="pagina--;accion(()=>actualizar())" x-text="t('btn_anterior')">Anterior</button><button :disabled="cargando || (pagina>=ultima || busy)" @click="pagina++;accion(()=>actualizar())" x-text="t('btn_siguiente')">Siguiente</button></div></div>

<div class="list"><form class="card" x-show="user.permisos.productos" @submit.prevent="guardarCategoria()"><h2 x-text="t('nueva_cat')">Nueva categoría</h2><label><span x-text="t('lbl_nombre')">Nombre</span><input x-model="categoriaNombre" required maxlength="100"></label><button :disabled="cargando || (busy)" x-text="t('btn_crear_cat')">Crear categoría</button></form><form class="card" x-show="user.permisos.stock" @submit.prevent="moverStock()"><h2 x-text="t('ajustar_inv')">Ajustar inventario</h2><label><span x-text="t('lbl_producto')">Producto</span><select x-model="stockForm.producto_id" required><option value="" x-text="t('opt_selecciona')">Selecciona</option><template x-for="p in productos" :key="p.id"><option :value="p.id" x-text="p.nombre"></option></template></select></label><label><span x-text="t('lbl_movimiento')">Movimiento</span><select x-model="stockForm.tipo"><option value="entrada" x-text="t('opt_entrada_merc')">Entrada de mercadería</option><option value="salida" x-text="t('opt_salida_merma')">Salida / merma</option><option value="ajuste" x-text="t('opt_conteo_fisico')">Conteo físico</option></select></label><label x-show="stockForm.tipo!=='ajuste'"><span x-text="t('lbl_cantidad')">Cantidad</span><input type="number" min="1" step="1" inputmode="numeric" x-model="stockForm.cantidad" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="stockForm.cantidad = $event.target.value.replace(/[^0-9]/g, '')"></label><label x-show="stockForm.tipo==='salida'"><input type="checkbox" x-model="stockForm.es_merma" style="width:auto">Es una merma: incluir su costo en el reporte</label><label x-show="stockForm.tipo==='ajuste'"><span x-text="t('lbl_stock_contado')">Stock contado</span><input type="number" min="0" step="1" inputmode="numeric" x-model="stockForm.stock_real" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="stockForm.stock_real = $event.target.value.replace(/[^0-9]/g, '')"></label><label><span x-text="t('lbl_motivo')">Motivo</span><input x-model="stockForm.motivo" required maxlength="255"></label><button class="primary" :disabled="cargando || (busy)" x-text="t('btn_registrar')">Registrar</button></form></div></section>

<section x-show="tab==='ventas'" class="cols"><div class="card" x-show="user.permisos.reportes"><h1 x-text="t('ventas_dia')">Ventas del día</h1><form class="row" @submit.prevent="verReporte()"><input type="date" :aria-label="t('fecha_reporte')" x-model="fecha" required><button :disabled="cargando || (busy)" x-text="t('btn_consultar')">Consultar</button></form><template x-if="reporte"><div><template x-for="k in ['ventas','cobros_brutos','devoluciones','costo_vendido','costo_mermas','ganancia_bruta','gastos','ganancia_neta']" :key="k"><div class="row"><span x-text="etiquetaReporte(k)"></span><strong x-text="money(reporte[k])"></strong></div></template><p x-text="reporte.pedidos_cobrados+' '+t('pedidos_cobrados')"></p><h2 x-text="t('mas_vendidos')">Más vendidos</h2><template x-for="(p,n) in reporte.top_productos" :key="n"><p x-text="p.producto+' · '+p.cantidad+' '+t('unidades')"></p></template></div></template></div><form class="card" x-show="user.permisos.gastos" @submit.prevent="guardarGasto()"><h2 x-text="gasto.id ? t('btn_editar') : t('reg_gasto')">Registrar gasto</h2><label><span x-text="t('lbl_descripcion')">Descripción</span><input x-model="gasto.descripcion" required maxlength="255"></label><label><span x-text="t('lbl_monto')">Monto</span><input type="number" min=".01" step=".01" x-model="gasto.monto" required @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><label><span x-text="t('lbl_categoria')">Categoría</span><input x-model="gasto.categoria" maxlength="50"></label><div class="actions"><button class="primary" :disabled="cargando || (busy)" x-text="gasto.id ? t('btn_guardar_prod') : t('btn_guardar_gasto')">Guardar gasto</button><button type="button" x-show="gasto.id" @click="cancelarEdicionGasto()" x-text="t('btn_cancelar')">Cancelar</button></div></form><div class="card" x-show="user.permisos.gastos"><h2 x-text="t('gastos_lista')">Historial de gastos</h2><template x-for="g in gastosLista" :key="g.id"><div class="row"><span><strong x-text="money(g.monto)"></strong> · <span x-text="g.descripcion"></span> <small class="muted" x-show="g.categoria" x-text="'(' + g.categoria + ')'"></small></span><div class="actions"><button type="button" :disabled="cargando || busy" @click="editarGasto(g)" x-text="t('btn_editar')">Editar</button><button type="button" :disabled="cargando || busy" @click="eliminarGasto(g)" x-text="t('btn_eliminar')">Eliminar</button></div></div></template><div class="row" x-show="gastosLista.length || paginaGastos > 1"><button type="button" :disabled="cargando || (paginaGastos <= 1 || busy)" @click="paginaGastos--;accion(()=>actualizar())" x-text="t('btn_anterior')">Anterior</button><small x-text="paginaGastos + ' / ' + ultimaGastos"></small><button type="button" :disabled="cargando || (paginaGastos >= ultimaGastos || busy)" @click="paginaGastos++;accion(()=>actualizar())" x-text="t('btn_siguiente')">Siguiente</button></div></div></section>

<section x-show="tab==='equipo' && user.permisos.equipo" class="cols team-section">

<div class="card"><h1 x-text="t('equipo_titulo')">Equipo y permisos</h1><p class="muted" x-text="t('equipo_sub')">Cada rol incluye funciones iniciales. Puedes adaptar los permisos de cada persona sin cambiar su puesto.</p>

<template x-for="u in usuarios" :key="u.id"><article class="team-member"><div><strong x-text="u.name"></strong><small x-text="nombreRol(u.rol)+' · '+(u.activo?t('estado_activo'):t('estado_desactivado'))"></small><small x-show="Object.keys(u.permisos_personalizados||{}).length" x-text="t('permisos_pers')">Permisos personalizados</small></div><div class="actions"><button x-show="u.editable" :disabled="busy || cargando" @click="editarPermisos(u)" x-text="t('btn_permisos')">Permisos</button><button x-show="u.editable" :disabled="busy || cargando" @click="activarUsuario(u)" x-text="u.activo?t('btn_desactivar'):t('btn_activar')"></button><button x-show="u.editable" :disabled="busy || cargando" @click="eliminarUsuario(u)" x-text="t('btn_eliminar')">Eliminar</button><span class="muted" x-show="!u.editable" x-text="u.id===user.id?t('tu_cuenta'):u.rol==='dueno'?t('acceso_dueno'):t('gestionado_dueno')"></span></div></article></template></div>

<form class="card" x-show="!editandoUsuario" @submit.prevent="crearUsuario()"><h2 x-text="t('nuevo_integrante')">Nuevo integrante</h2><label><span x-text="t('lbl_rol_inicial')">Rol inicial</span><select x-model="nuevoUsuario.rol"><template x-for="rol in rolesDisponibles" :key="rol"><option :value="rol" x-text="nombreRol(rol)"></option></template></select></label><p class="muted" x-text="t('nuevo_int_nota')">Después de crearlo, usa «Permisos» para añadir o quitar funciones. Por ejemplo, permitir que un mesero cobre.</p><label><span x-text="t('lbl_nombre')">Nombre</span><input x-model="nuevoUsuario.name" required maxlength="120" @input="nuevoUsuario.name = $event.target.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]/g, '')"></label><label><span x-text="t('lbl_correo')">Correo</span><input type="email" x-model="nuevoUsuario.email" required></label><label><span x-text="t('lbl_password')">Contraseña</span><input type="password" x-model="nuevoUsuario.password" minlength="8" required autocomplete="new-password"></label><button class="primary" :disabled="busy || cargando || !rolesDisponibles.length" x-text="t('btn_crear_int')">Crear integrante</button></form>

<form class="card permission-editor" x-show="editandoUsuario" @submit.prevent="guardarPermisos()"><h2 x-text="t('permisos_de')+(editandoUsuario?.name||'')"></h2><p class="muted" x-text="t('rol_base')+nombreRol(editandoUsuario?.rol)"></p><p x-text="t('permisos_inst')">Activa las funciones que esta persona necesita. Desmarca las que no debe utilizar.</p>

<template x-for="grupo in ['Operación','Administración']" :key="grupo"><fieldset><legend x-text="nombreGrupoPermiso(grupo)"></legend><template x-for="[clave,opcion] in Object.entries(catalogoPermisos?.permisos||{}).filter(([,p])=>p.grupo===grupo)" :key="clave"><label class="permission-option"><input type="checkbox" x-model="permisosEditados[clave]" :disabled="busy || cargando || !catalogoPermisos.delegables.includes(clave)"><span><strong x-text="nombrePermiso(clave, opcion.nombre)"></strong><small x-text="descPermiso(clave, opcion.descripcion)"></small><small class="permission-default" x-text="!catalogoPermisos.delegables.includes(clave)?t('solo_autorizado'):catalogoPermisos.roles[editandoUsuario?.rol]?.[clave]?t('incluido_rol'):t('adicional_rol')"></small></span></label></template></fieldset></template>

<p class="muted" x-text="t('permisos_nota')">No puedes cambiar tus propios permisos. Un turno de caja abierto debe cerrarse antes de retirar el acceso o desactivar la cuenta.</p><div class="actions"><button class="primary" :disabled="busy || cargando" x-text="t('btn_guardar_perm')">Guardar permisos</button><button type="button" :disabled="busy || cargando" @click="editandoUsuario=null" x-text="t('btn_volver')">Volver</button><button type="button" :disabled="busy || cargando" @click="restaurarPermisos()" x-text="t('btn_restablecer_rol')">Restablecer rol base</button></div></form>

</section>

</div>

<nav class="row" x-show="['pedidos','cocina','mesas'].includes(tab) && ultimaPedidos>1" aria-label="Paginación"><button @click="paginaOperativa(paginaPedidos-1)" :disabled="busy||cargando||paginaPedidos<=1" x-text="t('anterior_operacion')"></button><span x-text="paginaPedidos+' / '+ultimaPedidos+' · '+totalPedidos"></span><button @click="paginaOperativa(paginaPedidos+1)" :disabled="busy||cargando||paginaPedidos>=ultimaPedidos" x-text="t('siguiente_operacion')"></button></nav>

<section class="card" x-show="tab==='perfil'"><h2 x-text="t('sesiones_titulo')"></h2><div class="row"><button @click="cargarSesiones()" :disabled="busy" x-text="t('consultar_sesiones')"></button><button @click="cerrarOtrasSesiones()" :disabled="busy" x-text="t('cerrar_otras')"></button></div><template x-for="s in sesiones" :key="s.id"><div class="row"><span x-text="s.name+' · '+s.created_at"></span><span x-show="s.actual" x-text="t('sesion_actual')"></span><button x-show="!s.actual" @click="cerrarSesion(s.id)" :disabled="busy" x-text="t('cerrar_sesion')"></button></div></template></section>

<section class="card" x-show="user && tienePosPendiente"><p x-text="t('operacion_pendiente')"></p><button @click="guardarVenta(false)" :disabled="busy||cargando" x-text="t('reintentar') || 'Reintentar'"></button></section>

<form class="row" x-show="['pedidos','cocina'].includes(tab) && !vistaCocina" @submit.prevent="paginaPedidos=1;accion(()=>cargarPedidos())"><input x-model="filtroPedidos" maxlength="120" :aria-label="t('btn_buscar')"><button :disabled="busy||cargando" x-text="t('btn_buscar')"></button></form>

@include('layouts.herramientas-operacion')

</main></div></div></template>

<div class="modal" x-show="cobro" role="dialog" aria-modal="true" aria-label="Registrar pago"><form class="card dialog" @submit.prevent="pagar()"><h2 x-text="cobro?.esCuenta?'Cobrar cuenta de mesa':'Cobrar pedido #'+cobro?.id"></h2><p x-text="'Saldo pendiente: '+money(cobro?.saldo_pendiente ?? cobro?.total)"></p><template x-if="cobro?.esCuenta"><label><input type="checkbox" x-model="cobro.mantenerOcupada" :disabled="busy"> Los clientes se quedan en la mesa</label></template><label>Medio<select x-model="medio" :disabled="busy || cobro?.soloEfectivo"><option value="efectivo">Efectivo</option><option value="yape">Yape</option><option value="plin">Plin</option><option value="tarjeta">Tarjeta</option></select></label><label>Importe de este pago<input type="number" min="0" step=".01" x-model="montoCobro" :disabled="busy" @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><label x-show="medio==='efectivo'">Efectivo recibido<input type="number" min="0" step=".01" x-model="recibido" :disabled="busy" @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()"></label><p x-show="medio==='efectivo'" x-text="'Vuelto: '+money(Math.max(0,Number(recibido)-Number(montoCobro)))"></p><button type="button" @click="agregarPago()" :disabled="busy">Añadir medio de pago</button><template x-for="(p,i) in pagosCobro" :key="i"><div class="row"><span x-text="p.medio_pago+' · '+money(p.monto)"></span><button type="button" @click="pagosCobro.splice(i,1)" :disabled="busy">Quitar</button></div></template><p class="muted">Puedes registrar un abono o combinar medios. Confirma los pagos digitales en la cuenta del negocio; no hay verificación automática.</p><p class="alert" x-show="error" x-text="error"></p><button class="primary wide" :disabled="busy||(!caja && !cobro?.soloEfectivo)" :aria-busy="busy"><span class="payment-spinner" x-show="busy" aria-hidden="true"></span><span x-text="busy?'Registrando pago…':'Confirmar pago · '+money(pagosCobro.length?pagosCobro.reduce((n,p)=>n+Number(p.monto),0):montoCobro)">Confirmar pago</span></button><button type="button" class="wide" :disabled="busy" @click="cobro=null">Volver</button></form></div>

@include('layouts.operacion')

<div class="modal" x-show="posModalProducto" role="dialog" aria-modal="true" aria-label="Crear plato rápido" @click.self="if(!busy) posModalProducto=false">
    <form class="card dialog pos-quick-dialog" @submit.prevent="guardarProductoRapidoPos()">
        <div class="pos-dialog-head">
            <div>
                <h2>Nuevo plato en Punto de venta</h2>
                <p class="muted">Crea el plato o categoría aquí mismo y quedará listo para vender al instante.</p>
            </div>
            <button type="button" class="pos-dialog-close" :disabled="busy" @click="posModalProducto=false" aria-label="Cerrar">×</button>
        </div>

        <label>
            <span>Nombre del plato o bebida</span>
            <input x-model="posNuevoProd.nombre" maxlength="150" placeholder="Ej. Lomo Saltado, Limonada Frozen…" required :disabled="busy">
        </label>

        <div class="pos-form-row-3">
            <label>
                <span>Precio venta (S/)</span>
                <input type="number" min="0" step=".01" x-model="posNuevoProd.precio" placeholder="0.00" required :disabled="busy" @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()">
            </label>
            <label>
                <span>Costo (S/)</span>
                <input type="number" min="0" step=".01" x-model="posNuevoProd.costo" placeholder="0.00" required :disabled="busy" @keydown="if (['e', 'E', '+', '-'].includes($event.key)) $event.preventDefault()">
            </label>
            <label>
                <span>Stock inicial</span>
                <input type="number" min="0" step="1" inputmode="numeric" x-model="posNuevoProd.stock" required :disabled="busy" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="posNuevoProd.stock = $event.target.value.replace(/[^0-9]/g, '')">
            </label>
        </div>

        <div class="pos-cat-builder">
            <div class="pos-cat-builder-head">
                <span>Categoría</span>
                <button type="button" class="pos-link-btn" :disabled="busy" @click="posCreandoCat = !posCreandoCat" x-text="posCreandoCat ? 'Elegir categoría existente' : '+ Crear categoría nueva'"></button>
            </div>
            <div x-show="!posCreandoCat">
                <select x-model="posNuevoProd.categoria_id" :disabled="busy">
                    <option value="">Sin categoría</option>
                    <template x-for="c in categorias" :key="c.id">
                        <option :value="c.id" x-text="c.nombre"></option>
                    </template>
                </select>
            </div>
            <div class="pos-new-cat-inline" x-show="posCreandoCat">
                <input x-model="posNuevaCatNombre" maxlength="100" placeholder="Nombre de la nueva categoría (ej. Bebidas, Postres)" :disabled="busy">
                <button type="button" class="primary" :disabled="busy || !posNuevaCatNombre.trim()" @click="crearCategoriaRapidaPos()">Crear</button>
            </div>
        </div>

        <label>
            <span>Foto del plato (subir imagen o pegar enlace HTTPS)</span>
            <input type="file" accept="image/jpeg,image/png,image/webp" :disabled="busy" @change="posNuevoProd.foto = $event.target.files[0] || null">
        </label>
        <label x-show="!posNuevoProd.foto">
            <span>O enlace de imagen (opcional)</span>
            <input x-model="posNuevoProd.imagen" maxlength="255" placeholder="https://…/plato.webp" :disabled="busy">
        </label>

        <label class="pos-check-inline">
            <input type="checkbox" x-model="posNuevoProd.requiere_cocina" :disabled="busy">
            <span>Enviar a pantalla de cocina cuando se venda</span>
        </label>

        <p class="alert" x-show="error" x-text="error"></p>

        <div class="pos-dialog-actions">
            <button type="submit" class="primary wide" :disabled="busy">Guardar y mostrar en Punto de venta</button>
            <div class="pos-dialog-subactions">
                <button type="button" :disabled="busy" @click="posModalProducto=false;ir('productos')">Ir a inventario avanzado / 3D</button>
                <button type="button" :disabled="busy" @click="posModalProducto=false">Cancelar</button>
            </div>
        </div>
    </form>
</div>

<div class="modal" x-show="posStockProd" role="dialog" aria-modal="true" aria-label="Recarga rápida de stock" @click.self="if(!busy) posStockProd=null">
    <form class="card dialog pos-stock-dialog" @submit.prevent="confirmarRecargaStockPos()">
        <div class="pos-dialog-head">
            <div>
                <h2 x-text="'Recargar stock · ' + (posStockProd?.nombre || '')"></h2>
                <p class="muted" x-text="'Stock disponible actual: ' + ((posStockProd?.stock_disponible ?? posStockProd?.stock) || 0) + ' unidades'"></p>
            </div>
            <button type="button" class="pos-dialog-close" :disabled="busy" @click="posStockProd=null" aria-label="Cerrar">×</button>
        </div>
        <div class="pos-stock-presets">
            <button type="button" :disabled="busy" @click="confirmarRecargaStockPos(5)">+5 porciones</button>
            <button type="button" :disabled="busy" @click="confirmarRecargaStockPos(10)">+10 porciones</button>
            <button type="button" :disabled="busy" @click="confirmarRecargaStockPos(20)">+20 porciones</button>
            <button type="button" :disabled="busy" @click="confirmarRecargaStockPos(50)">+50 porciones</button>
        </div>
        <label>
            <span>O ingresa la cantidad exacta a sumar</span>
            <input type="number" min="1" step="1" inputmode="numeric" x-model="posStockCant" required :disabled="busy" @keydown="if (['e', 'E', '+', '-', '.'].includes($event.key)) $event.preventDefault()" @input="posStockCant = $event.target.value.replace(/[^0-9]/g, '')">
        </label>
        <div class="pos-dialog-actions">
            <button type="submit" class="primary wide" :disabled="busy" x-text="'Sumar +' + (posStockCant || 0) + ' al stock'"></button>
            <button type="button" class="wide" :disabled="busy" @click="posStockProd=null">Cancelar</button>
        </div>
    </form>
</div>

<div class="modal" x-show="comprobante" role="dialog" aria-modal="true" :aria-label="t('constancia_venta')"><div class="card dialog receipt"><h2 x-text="user?.restaurante?.nombre"></h2><p x-text="comprobante?.esComanda?'Comanda de cocina':comprobante?.esCuenta?'Cuenta de mesa':t('constancia_venta')"></p><p x-text="(comprobante?.esCuenta?'Cuenta #':t('pedido_num'))+comprobante?.id"></p><p x-text="comprobante?.cliente_nombre"></p><div x-show="comprobante?.esComanda"><p x-show="comprobante?.created_at" x-text="new Date(comprobante?.created_at).toLocaleString(locale)"></p><p x-show="comprobante?.notas"><strong x-text="t('cocina_notas') + ': '"></strong><span x-text="comprobante?.notas"></span></p></div><template x-for="d in comprobante?.detalles || []" :key="d.id"><div class="row"><span x-text="d.cantidad+' × '+d.nombre_producto"></span><span x-show="!comprobante?.esComanda" x-text="money(d.subtotal)"></span></div></template><div class="sep"></div><p x-show="!comprobante?.esComanda" x-text="t('total_dp')+money(comprobante?.total)"></p><p x-show="!comprobante?.esComanda" x-text="t('pago_dp')+(comprobante?.medio_pago || (Number(comprobante?.pendiente ?? comprobante?.saldo_pendiente)>0?'Pendiente':'Registrado'))"></p><p x-show="!comprobante?.esComanda && !comprobante?.esCuenta" x-text="t('recibido_dp')+money(comprobante?.recibido)"></p><p x-show="!comprobante?.esComanda && !comprobante?.esCuenta" x-text="t('vuelto_lbl')+money(comprobante?.vuelto)"></p><p x-show="!comprobante?.esComanda" x-text="'Saldo pendiente: '+money(comprobante?.saldo_pendiente ?? comprobante?.pendiente ?? 0)"></p><small x-show="!comprobante?.esComanda" x-text="t('no_sunat')">No es comprobante de pago electrónico SUNAT.</small><button class="primary wide" @click="imprimir()" x-text="t('btn_imprimir')">Imprimir</button><button class="wide" @click="comprobante=null" x-text="t('btn_cerrar')">Cerrar</button></div></div>

</div></body></html>

