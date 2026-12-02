@extends('layouts.app')

@section('content')
<div class="max-w-[1300px] mx-auto">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-2 text-sm text-gray-600">
            <a href="{{ route('elementos.index') }}" class="hover:text-black font-medium">← Volver al inventario</a>
            <span>/</span>
            <span class="text-black font-semibold">{{ $elemento->presenter()->identificadorCompleto() }}</span>
        </div>
        <div class="flex items-center gap-3">
            @if($elemento->estado === \App\Enums\EstadoElemento::PRESTADO)
                <button type="button" disabled title="No es posible iniciar un ticket sobre un activo en préstamo. Registre la devolución primero." class="inline-flex items-center gap-2 bg-gray-100 border border-gray-300 text-gray-400 font-bold py-2.5 px-4 rounded-xl cursor-not-allowed text-sm shadow-xs opacity-80" aria-disabled="true">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Iniciar Ticket</span>
                    <span class="text-[10px] bg-amber-100 text-amber-800 font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider">Prestado</span>
                </button>
            @else
                <a href="{{ route('tickets.create', ['elemento_id' => $elemento->id]) }}" class="inline-flex items-center gap-2 bg-[#fbc101] hover:bg-amber-400 text-black font-extrabold py-2.5 px-4 rounded-xl shadow-sm transition-all text-sm">
                    <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Iniciar Ticket</span>
                </a>
            @endif
            @if(Auth::user()->canManageMovimientos())
                <a href="{{ route('movimientos.rapido', ['elemento_id' => $elemento->id]) }}" class="inline-flex items-center gap-2 bg-[#fbc101] hover:bg-amber-400 text-black font-extrabold py-2.5 px-4 rounded-xl shadow-sm transition-all text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Registrar Movimiento / Préstamo
                </a>
            @endif
            @if(Auth::user()->canManageElementos())
                <a href="{{ route('elementos.edit', $elemento->id) }}" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 border border-gray-300 text-gray-800 font-bold py-2.5 px-4 rounded-xl shadow-sm text-sm transition-all">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    Editar Ficha
                </a>
            @endif
        </div>
    </div>

    <!-- Dual-Pane Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left Pane: Identification & Current State Card -->
        <div class="lg:col-span-4 bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden sticky top-20">
            <!-- Header Banner -->
            <div class="bg-gradient-to-r from-amber-100 to-amber-50 p-5 border-b border-amber-200/60">
                <div class="flex items-center justify-between mb-2">
                    <span class="inline-flex items-center text-xs font-bold uppercase tracking-wider px-2.5 py-1 bg-amber-50 text-amber-900 border border-[#fbc101] rounded-xl">
                        {{ strtoupper($elemento->tipo?->nombre ?? 'Activo') }}
                    </span>
                    {!! $elemento->presenter()->statusBadge() !!}
                </div>
                <h1 class="text-xl font-bold text-gray-900 leading-tight">
                    {{ $elemento->marca ?: 'Genérico' }} {{ $elemento->modelo }}
                </h1>
                <p class="text-xs text-gray-500 mt-1">ID Técnico: #{{ $elemento->id }}</p>
            </div>

            <!-- Identifiers Grid -->
            <div class="p-5 space-y-4 text-sm divide-y divide-gray-100">
                <div class="pt-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Identificadores Oficiales</span>
                    <div class="grid grid-cols-2 gap-3 mt-2">
                        <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                            <span class="text-xs text-gray-500 block">Nro LIA</span>
                            <span class="font-mono font-bold text-gray-900 text-sm">{{ $elemento->nro_lia ?: 'Sin Asignar' }}</span>
                        </div>
                        <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                            <span class="text-xs text-gray-500 block">Nro UNSJ</span>
                            <span class="font-mono font-bold text-gray-900 text-sm">{{ $elemento->nro_unsj ?: 'Sin Asignar' }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 space-y-2.5">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Ubicación Actual</span>
                        <span class="font-semibold text-gray-900 text-right">{{ $elemento->presenter()->puestoUbicacion() }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Nro de Serie</span>
                        <span class="font-mono text-gray-800">{{ $elemento->nro_serie ?: 'S/N' }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Año de Adquisición</span>
                        <span class="font-medium text-gray-800">{{ $elemento->anio_compra ?: ($elemento->fecha_adquisicion ? $elemento->fecha_adquisicion->format('Y') : '-') }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Garantía</span>
                        <span>{!! $elemento->presenter()->garantiaBadge() !!}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500">Cantidad</span>
                        <span class="font-semibold text-gray-900">{{ $elemento->cantidad }} unidad(es)</span>
                    </div>
                </div>

                <!-- Resumen Rápido: Estados, Movimientos y Tickets -->
                @php
                    $ticketsPrimariosCount = $ticketsAsociados->filter(fn($t) => ($t->pivot?->rol ?? $t->rol_en_ticket_fallback ?? 'primario') === 'primario')->count();
                    $ticketsSecundariosCount = $ticketsAsociados->count() - $ticketsPrimariosCount;
                @endphp
                <div class="pt-4 grid grid-cols-3 gap-2 text-center">
                    <button type="button" onclick="cambiarPestana('estados')" class="bg-gray-50 hover:bg-amber-50 p-2 rounded-lg border border-gray-200 transition-colors">
                        <span class="text-[10px] font-bold text-gray-400 uppercase block">Estados</span>
                        <span class="text-sm font-black text-gray-900">{{ $historialEstados->count() }}</span>
                    </button>
                    <button type="button" onclick="cambiarPestana('timeline'); filtrarLineaTiempo('movimiento')" class="bg-gray-50 hover:bg-amber-50 p-2 rounded-lg border border-gray-200 transition-colors">
                        <span class="text-[10px] font-bold text-gray-400 uppercase block">Movimientos</span>
                        <span class="text-sm font-black text-gray-900">{{ $movimientosFisicos->count() }}</span>
                    </button>
                    <button type="button" onclick="cambiarPestana('tickets')" class="bg-gray-50 hover:bg-amber-50 p-2 rounded-lg border border-gray-200 transition-colors">
                        <span class="text-[10px] font-bold text-gray-400 uppercase block">Tickets</span>
                        <span class="text-sm font-black text-gray-900">{{ $ticketsAsociados->count() }}</span>
                        @if($ticketsAsociados->isNotEmpty())
                            <span class="text-[9px] text-gray-500 block">{{ $ticketsPrimariosCount }}P / {{ $ticketsSecundariosCount }}S</span>
                        @endif
                    </button>
                </div>

                <!-- Préstamo Activo Warning (if applicable) -->
                @if($elemento->ultimoMovimiento && $elemento->ultimoMovimiento->esPrestamo() && !$elemento->ultimoMovimiento->fecha_devolucion)
                    <div class="pt-4 bg-amber-50 p-3 rounded-lg border border-amber-200 mt-2">
                        <div class="flex items-center gap-2 text-amber-900 font-bold text-xs uppercase tracking-wide">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                            Préstamo Externo Activo
                        </div>
                        <p class="text-xs text-amber-800 mt-1">
                            Solicitante: <strong>{{ $elemento->ultimoMovimiento->solicitante }}</strong>
                        </p>
                        <p class="text-xs text-amber-700">
                            Salida: {{ $elemento->ultimoMovimiento->fecha_prestamo ? $elemento->ultimoMovimiento->fecha_prestamo->format('d/m/Y') : '-' }} (hace {{ $elemento->ultimoMovimiento->diasPrestado() }} días)
                        </p>
                    </div>
                @endif
            </div>

            <!-- Direct Actions -->
            @if(Auth::user()->hasRole('rev'))
                <div class="p-4 bg-gray-50 border-t border-gray-100 flex flex-col gap-2">
                    <a href="{{ route('reportes.show', ['tipo' => 'ubicacion-trazabilidad', 'elemento_id' => $elemento->id]) }}" class="inline-flex items-center justify-center gap-2 text-center text-xs text-black font-extrabold py-2.5 px-4 rounded-xl bg-[#fbc101] hover:bg-amber-400 transition-all shadow-xs w-full">
                        <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Ver Reporte de Trazabilidad Oficial</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- Right Pane: Tabs (Timeline, Specs, Notes) -->
        <div class="lg:col-span-8 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <!-- Tabs Navigation -->
            <div class="border-b border-gray-200 mb-6">
                <nav class="flex flex-wrap gap-4 sm:gap-6 -mb-px" id="detail-tabs">
                    <button type="button" onclick="cambiarPestana('timeline')" id="tab-btn-timeline" class="tab-button border-b-2 border-amber-500 text-amber-700 font-bold py-3 text-sm flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Línea de Tiempo ({{ $eventosTimeline->count() }})
                    </button>
                    <button type="button" onclick="cambiarPestana('estados')" id="tab-btn-estados" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold py-3 text-sm flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Estados ({{ $historialEstados->count() }})
                    </button>
                    <button type="button" onclick="cambiarPestana('tickets')" id="tab-btn-tickets" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold py-3 text-sm flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Tickets ({{ $ticketsAsociados->count() }})
                    </button>
                    <button type="button" onclick="cambiarPestana('specs')" id="tab-btn-specs" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold py-3 text-sm flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                        Especificaciones de Hardware
                    </button>
                    <button type="button" onclick="cambiarPestana('notas')" id="tab-btn-notas" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-semibold py-3 text-sm flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                        Notas y Componentes
                    </button>
                </nav>
            </div>

            <!-- Tab Content 1: Timeline -->
            <div id="tab-content-timeline" class="tab-pane">
                @php
                    $conteoTickets = $ticketsAsociados->count();
                    $conteoFisicos = $movimientosFisicos->count();
                @endphp

                <!-- Filtros Interactivos de la Línea de Tiempo -->
                <div class="flex items-center gap-2 mb-6 pb-3 border-b border-gray-100 flex-wrap">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mr-1">Filtrar:</span>
                    <button type="button" onclick="filtrarLineaTiempo('todos')" id="filter-btn-todos" class="filter-timeline-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-100 text-amber-950 border border-[#fbc101] shadow-2xs transition-all flex items-center gap-1.5">
                        <span>Todos</span>
                        <span class="px-1.5 py-0.2 bg-white/80 rounded-md text-[10px]">{{ $eventosTimeline->count() }}</span>
                    </button>
                    <button type="button" onclick="filtrarLineaTiempo('movimiento')" id="filter-btn-movimiento" class="filter-timeline-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 shadow-2xs transition-all flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <span>Solo Movimientos</span>
                        <span class="px-1.5 py-0.2 bg-gray-100 rounded-md text-[10px]">{{ $conteoFisicos }}</span>
                    </button>
                    <button type="button" onclick="filtrarLineaTiempo('ticket')" id="filter-btn-ticket" class="filter-timeline-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 shadow-2xs transition-all flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Solo Tickets</span>
                        <span class="px-1.5 py-0.2 bg-amber-50 text-amber-900 border border-amber-200 rounded-md text-[10px]">{{ $conteoTickets }}</span>
                    </button>
                </div>

                <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-amber-200">
                    @forelse($eventosTimeline as $index => $m)
                        @php
                            $esTicket = $m->esTicket();
                            $eventoTipo = $esTicket ? 'ticket' : 'movimiento';
                            $rolTicket = $esTicket ? ($m->pivot?->rol ?? $m->rol_en_ticket_fallback ?? 'primario') : null;
                        @endphp
                        <div class="relative group timeline-item" data-evento-tipo="{{ $eventoTipo }}">
                            <!-- Bullet -->
                            @if($esTicket)
                                <div class="absolute -left-[29px] top-1.5 w-4 h-4 rounded-full bg-amber-500 border-2 border-white ring-2 ring-amber-400 flex items-center justify-center text-white" title="Ticket de Avería Técnica">
                                    <div class="w-1.5 h-1.5 bg-white rounded-full"></div>
                                </div>
                            @else
                                <div class="absolute -left-[29px] top-1.5 w-3.5 h-3.5 rounded-full {{ $index === 0 ? 'bg-[#fbc101] ring-4 ring-amber-200 border border-[#aa8301]' : 'bg-amber-400 border border-amber-600' }}"></div>
                            @endif
                            
                            <!-- Card -->
                            @if($esTicket)
                                <div class="bg-amber-50/40 rounded-xl p-4 border-l-4 border-l-amber-500 border border-amber-200/80 shadow-xs hover:border-amber-300 transition-colors">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-black px-2.5 py-1 rounded-xl bg-amber-500 text-white shadow-2xs">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Ticket de Avería</span>
                                            </span>
                                            @php
                                                $est = $m->estado_ticket ?? 'abierto';
                                                $claseEstado = match($est) {
                                                    'cerrado', 'resuelto' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                                    'solucionado' => 'bg-sky-100 text-sky-800 border-sky-300',
                                                    'en_proceso' => 'bg-amber-100 text-amber-900 border-amber-300',
                                                    'baja' => 'bg-rose-100 text-rose-800 border-rose-300',
                                                    default => 'bg-amber-100 text-amber-800 border-amber-300',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center text-[11px] font-bold px-2 py-0.5 rounded-lg border {{ $claseEstado }}">
                                                {{ ucfirst($est) }}
                                            </span>
                                            <span class="inline-flex items-center text-[10px] font-black px-2 py-0.5 rounded-lg border {{ $rolTicket === 'secundario' ? 'bg-indigo-100 text-indigo-900 border-indigo-300' : 'bg-blue-100 text-blue-900 border-blue-300' }}">
                                                {{ $rolTicket === 'secundario' ? 'Secundario' : 'Primario' }}
                                            </span>
                                            @if($index === 0)
                                                <span class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-xl bg-amber-100 text-amber-950 border border-[#fbc101]">Último Evento</span>
                                            @endif
                                        </div>
                                        <span class="text-xs text-gray-500 font-mono">
                                            {{ $m->fecha ? $m->fecha->format('d/m/Y H:i') : '-' }}
                                        </span>
                                    </div>

                                    <div class="text-sm space-y-2 text-gray-700">
                                        <h4 class="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            {{ $m->titulo_display }}
                                        </h4>
                                        @if($m->comentario)
                                            <p class="text-xs text-gray-600 italic bg-white p-2.5 rounded-lg border border-amber-200/60">
                                                "{{ $m->comentario }}"
                                            </p>
                                        @endif
                                        <div class="text-xs text-gray-500">
                                            <span>Espacio / Sala al registrar: <strong class="text-gray-800">{{ $m->presenter()->destinoTexto() }}</strong></span>
                                        </div>
                                        
                                        <div class="flex items-center justify-between text-[11px] text-gray-500 pt-2 border-t border-amber-200/60">
                                            <span>Ticket Técnico #{{ $m->id }} • Reportado por: <strong class="text-gray-800">{{ $m->usuario?->nombre ?? 'Sistema' }}</strong></span>
                                            <a href="{{ route('tickets.show', $m->id) }}" class="inline-flex items-center gap-1 bg-[#fbc101] hover:bg-amber-400 text-black font-extrabold px-3 py-1.5 rounded-xl text-xs shadow-2xs transition-all">
                                                <span>Ver / Gestionar Ticket</span>
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200/80 hover:border-amber-300 transition-colors">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2">
                                            {!! $m->presenter()->tipoBadge() !!}
                                            @if($index === 0)
                                                <span class="inline-flex items-center text-xs font-bold px-2.5 py-1 rounded-xl bg-amber-100 text-amber-950 border border-[#fbc101]">Último Movimiento</span>
                                            @endif
                                        </div>
                                        <span class="text-xs text-gray-500 font-mono">
                                            {{ $m->fecha ? $m->fecha->format('d/m/Y H:i') : '-' }}
                                        </span>
                                    </div>

                                    <div class="text-sm space-y-1.5 text-gray-700">
                                        <p>
                                            <span class="text-gray-500 text-xs uppercase font-semibold">Destino:</span>
                                            <strong class="text-gray-900">{{ $m->presenter()->destinoTexto() }}</strong>
                                        </p>
                                        @if($m->esPrestamo())
                                            <p class="text-amber-900 bg-amber-50/80 p-2 rounded border border-amber-200 text-xs">
                                                <strong>Docente / Solicitante:</strong> {{ $m->solicitante ?: 'No registrado' }}
                                                @if($m->fecha_devolucion)
                                                    <br><span class="text-emerald-700 font-semibold">Devuelto el: {{ Carbon\Carbon::parse($m->fecha_devolucion)->format('d/m/Y') }}</span>
                                                @else
                                                    <br><span class="text-amber-700 font-semibold">En curso ({{ $m->diasPrestado() }} días)</span>
                                                @endif
                                            </p>
                                        @endif
                                        @if($m->comentario)
                                            <p class="text-xs text-gray-600 italic bg-white p-2 rounded border border-gray-100">
                                                "{{ $m->comentario }}"
                                            </p>
                                        @endif
                                        
                                        <div class="flex items-center justify-between text-[11px] text-gray-500 pt-1.5 border-t border-gray-100">
                                            <div>
                                                @if($m->correccion_de_id)
                                                    <span class="text-purple-700 font-bold bg-purple-50 px-2 py-0.5 rounded border border-purple-200">
                                                        Subsanación del Movimiento #{{ $m->correccion_de_id }}
                                                    </span>
                                                @else
                                                    <span>Movimiento #{{ $m->id }}</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <span>Registrado por: <strong class="text-gray-800">{{ $m->usuario?->nombre ?? 'Sistema' }}</strong></span>
                                                @if(Auth::user()->canManageMovimientos())
                                                    <button type="button" onclick="abrirModalCorreccion({{ $m->id }}, '{{ $m->ubicacion_id }}', '{{ $m->puesto }}', '{{ addslashes($m->solicitante ?? '') }}')" class="inline-flex items-center gap-1.5 bg-[#fbc101] hover:bg-amber-400 text-black font-extrabold px-3 py-1.5 rounded-xl text-xs shadow-2xs transition-all">
                                                        <svg class="w-3.5 h-3.5 text-black" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                        <span>Enmendar Error</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-gray-400 text-sm">
                            No existen movimientos registrados para este activo.
                        </div>
                    @endforelse

                    <div id="timeline-empty-filter" class="hidden py-8 text-center text-gray-400 text-sm bg-gray-50 rounded-xl border border-dashed border-gray-200">
                        No se encontraron eventos para el filtro seleccionado.
                    </div>
                </div>
            </div>

            <!-- Tab Content: Estados -->
            <div id="tab-content-estados" class="tab-pane hidden space-y-4">
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block">Estado Operativo Actual</span>
                        <p class="text-xs text-gray-600 mt-0.5">Determinado por la trayectoria de movimientos y tickets del activo.</p>
                    </div>
                    <div>{!! $elemento->presenter()->statusBadge() !!}</div>
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Historial de Estados ({{ $historialEstados->count() }})</h3>
                    @forelse($historialEstados as $hEst)
                        <div class="bg-white rounded-xl p-3.5 border border-gray-200 flex flex-wrap items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center text-[11px] font-bold px-2.5 py-0.5 rounded-lg border {{ $hEst['badge_class'] }}">
                                        {{ $hEst['estado'] }}
                                    </span>
                                    <span class="text-xs font-bold text-gray-900">{{ $hEst['motivo'] }}</span>
                                </div>
                                <p class="text-[11px] text-gray-500">Ubicación: <strong class="text-gray-700">{{ $hEst['ubicacion'] }}</strong> • Por: {{ $hEst['usuario'] }}</p>
                            </div>
                            <span class="text-xs font-mono text-gray-400">
                                {{ $hEst['fecha'] ? \Carbon\Carbon::parse($hEst['fecha'])->format('d/m/Y H:i') : '-' }}
                            </span>
                        </div>
                    @empty
                        <div class="py-8 text-center text-gray-400 text-sm">No hay transiciones de estado registradas.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tab Content: Tickets (Primarios y Secundarios) -->
            <div id="tab-content-tickets" class="tab-pane hidden space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-gray-100">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">
                        Tickets Asociados al Activo ({{ $ticketsAsociados->count() }})
                    </h3>
                    <div class="flex items-center gap-2 text-[11px]">
                        <span class="px-2 py-0.5 rounded-lg bg-blue-100 text-blue-900 font-bold border border-blue-200">Primario: {{ $ticketsPrimariosCount }}</span>
                        <span class="px-2 py-0.5 rounded-lg bg-indigo-100 text-indigo-900 font-bold border border-indigo-200">Secundario: {{ $ticketsSecundariosCount }}</span>
                    </div>
                </div>

                @forelse($ticketsAsociados as $tkt)
                    @php
                        $rolTkt = $tkt->pivot?->rol ?? $tkt->rol_en_ticket_fallback ?? 'primario';
                        $estTkt = $tkt->estado_ticket ?? 'abierto';
                    @endphp
                    <div class="bg-white rounded-xl p-4 border {{ $rolTkt === 'secundario' ? 'border-indigo-200 bg-indigo-50/20' : 'border-amber-200 bg-amber-50/20' }} space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-black text-gray-700">#{{ $tkt->id }}</span>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase border {{ $rolTkt === 'secundario' ? 'bg-indigo-100 text-indigo-900 border-indigo-300' : 'bg-blue-100 text-blue-900 border-blue-300' }}">
                                    Ticket {{ ucfirst($rolTkt) }}
                                </span>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-gray-100 text-gray-800 border border-gray-200">
                                    {{ ucfirst($estTkt) }}
                                </span>
                            </div>
                            <span class="text-xs font-mono text-gray-400">{{ $tkt->fecha ? $tkt->fecha->format('d/m/Y H:i') : '-' }}</span>
                        </div>
                        <h4 class="text-sm font-bold text-gray-900">{{ $tkt->titulo_display }}</h4>
                        @if($tkt->pivot?->observacion)
                            <p class="text-xs text-indigo-800 font-medium">{{ $tkt->pivot->observacion }}</p>
                        @endif
                        @if($tkt->solucion_marcada)
                            <div class="p-2.5 rounded-lg bg-amber-50 border border-[#fbc101]/60 text-xs text-gray-800">
                                <strong class="text-amber-950">Solución:</strong> {{ Str::limit(trim(strip_tags($tkt->solucion_marcada->mensaje)), 140, '...') }}
                            </div>
                        @endif
                        <div class="pt-1 flex justify-end">
                            <a href="{{ route('tickets.show', $tkt->id) }}" class="inline-flex items-center gap-1 bg-[#fbc101] hover:bg-amber-400 text-black font-extrabold px-3 py-1.5 rounded-xl text-xs">
                                <span>Ingresar al Ticket</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-gray-400 text-sm">
                        Este activo no registra tickets primarios ni secundarios.
                    </div>
                @endforelse
            </div>

            <!-- Tab Content 2: Technical Hardware Specs (Atributos Dinámicos Pivot) -->
            <div id="tab-content-specs" class="tab-pane hidden">
                <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4">Configuración y Atributos Técnicos</h3>
                    @if($elemento->valoresAtributos->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($elemento->valoresAtributos as $va)
                                <div class="bg-white p-3.5 rounded-lg border border-gray-200 shadow-2xs">
                                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">
                                        {{ $va->atributo?->nombre ?? 'Característica' }}
                                    </span>
                                    <span class="text-sm font-black text-gray-900 mt-1 block">
                                        {{ $va->valor }}
                                        @if($va->atributo?->unidad_medida)
                                            <span class="text-xs text-gray-500 font-normal ml-0.5">({{ $va->atributo->unidad_medida }})</span>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="py-12 text-center text-gray-400 text-sm">
                            <p>No se cargaron especificaciones de hardware detalladas para este dispositivo.</p>
                            @if(Auth::user()->canManageElementos())
                                <a href="{{ route('elementos.edit', $elemento->id) }}" class="inline-block mt-3 text-xs text-amber-700 underline font-semibold">Configurar especificaciones</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tab Content 3: Notes & Observations -->
            <div id="tab-content-notas" class="tab-pane hidden">
                <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-3">Observaciones y Notas Patrimoniales</h3>
                    @if($elemento->observaciones)
                        <div class="bg-white p-4 rounded-lg border border-gray-200 text-gray-800 text-sm whitespace-pre-line leading-relaxed shadow-2xs">
                            {{ $elemento->observaciones }}
                        </div>
                    @else
                        <p class="text-gray-400 text-sm italic py-8 text-center">Sin notas ni observaciones registradas.</p>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal de Enmienda / Corrección Oficial de Movimiento Inmutable -->
<div id="modal-correccion" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 max-w-lg w-full overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-gray-100 bg-amber-50/70 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-900" id="correccion-titulo">Enmendar Movimiento</h3>
                <p class="text-xs text-gray-600 mt-0.5">El movimiento original permanecerá inmutable. Se creará una enmienda oficial enlazada.</p>
            </div>
            <button type="button" onclick="cerrarModalCorreccion()" class="text-gray-400 hover:text-black p-1 rounded-lg hover:bg-gray-200 transition-colors" aria-label="Cerrar modal">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-correccion" method="POST" action="" class="p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                    Motivo de la Corrección / Error Cometido <span class="text-red-500 font-bold">*</span>
                </label>
                <input type="text" name="motivo_correccion" id="correccion-motivo" required placeholder="Ej. Se asignó por error Puesto 02 en lugar de Puesto 08" class="w-full px-3 py-2 border rounded-lg text-sm bg-white font-medium focus:ring-2 focus:ring-amber-400 focus:outline-none">
                <p class="text-[11px] text-gray-500 mt-1">Este motivo quedará asentado en la bitácora de auditoría institucional.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Sala Correcta</label>
                    <select name="ubicacion_id" id="correccion-ubicacion" class="w-full px-3 py-2 border rounded-lg text-sm bg-white font-semibold">
                        @foreach(\App\Models\Ubicacion::all() as $ub)
                            <option value="{{ $ub->id }}">{{ $ub->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Puesto Correcto</label>
                    <input type="text" name="puesto" id="correccion-puesto" placeholder="Ej. Puesto 04" class="w-full px-3 py-2 border rounded-lg text-sm bg-white">
                </div>
            </div>

            <div id="campo-solicitante-correccion" class="hidden">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Solicitante del Préstamo</label>
                <input type="text" name="solicitante" id="correccion-solicitante" class="w-full px-3 py-2 border rounded-lg text-sm bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Observaciones Adicionales</label>
                <textarea name="comentario" rows="2" placeholder="Detalle técnico adicional..." class="w-full px-3 py-2 border rounded-lg text-sm bg-white"></textarea>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <button type="button" onclick="cerrarModalCorreccion()" class="px-4 py-2 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 font-bold rounded-xl text-xs shadow-sm transition-all">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-[#fbc101] hover:bg-amber-400 text-black font-extrabold rounded-xl text-xs shadow-sm transition-all inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Registrar Enmienda Oficial</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function cambiarPestana(target) {
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('border-amber-500', 'text-amber-700', 'font-bold');
            btn.classList.add('border-transparent', 'text-gray-500', 'font-semibold');
        });
        document.querySelectorAll('.tab-pane').forEach(pane => {
            pane.classList.add('hidden');
        });

        const activeBtn = document.getElementById('tab-btn-' + target);
        const activePane = document.getElementById('tab-content-' + target);

        if (activeBtn) {
            activeBtn.classList.add('border-amber-500', 'text-amber-700', 'font-bold');
            activeBtn.classList.remove('border-transparent', 'text-gray-500', 'font-semibold');
        }
        if (activePane) {
            activePane.classList.remove('hidden');
        }
    }

    function abrirModalCorreccion(movimientoId, ubicacionId, puesto, solicitante) {
        document.getElementById('form-correccion').action = '/movimientos/' + movimientoId + '/correccion';
        document.getElementById('correccion-titulo').innerText = 'Enmendar Movimiento #' + movimientoId;
        
        if (ubicacionId) {
            document.getElementById('correccion-ubicacion').value = ubicacionId;
        }
        document.getElementById('correccion-puesto').value = puesto || '';
        
        const wrapSolicitante = document.getElementById('campo-solicitante-correccion');
        if (solicitante) {
            wrapSolicitante.classList.remove('hidden');
            document.getElementById('correccion-solicitante').value = solicitante;
        } else {
            wrapSolicitante.classList.add('hidden');
        }

        document.getElementById('modal-correccion').classList.remove('hidden');
    }

    function cerrarModalCorreccion() {
        document.getElementById('modal-correccion').classList.add('hidden');
        document.getElementById('form-correccion').reset();
    }

    function filtrarLineaTiempo(filtro) {
        document.querySelectorAll('.filter-timeline-btn').forEach(btn => {
            btn.classList.remove('bg-amber-100', 'text-amber-950', 'border-[#fbc101]', 'font-bold');
            btn.classList.add('bg-white', 'text-gray-600', 'border-gray-200', 'hover:bg-gray-50');
        });
        const activeBtn = document.getElementById('filter-btn-' + filtro);
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-gray-600', 'border-gray-200', 'hover:bg-gray-50');
            activeBtn.classList.add('bg-amber-100', 'text-amber-950', 'border-[#fbc101]', 'font-bold');
        }

        let visibles = 0;
        document.querySelectorAll('.timeline-item').forEach(item => {
            const tipo = item.getAttribute('data-evento-tipo');
            if (filtro === 'todos' || tipo === filtro) {
                item.classList.remove('hidden');
                visibles++;
            } else {
                item.classList.add('hidden');
            }
        });

        const emptyMsg = document.getElementById('timeline-empty-filter');
        if (emptyMsg) {
            if (visibles === 0) {
                emptyMsg.classList.remove('hidden');
            } else {
                emptyMsg.classList.add('hidden');
            }
        }
    }
</script>
@endsection
