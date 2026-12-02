<?php

namespace App\Http\Controllers;

use App\Enums\EstadoElemento;
use App\Http\Requests\StoreElementoRequest;
use App\Http\Requests\UpdateElementoRequest;
use App\Models\Elemento;
use App\Models\Movimiento;
use App\Models\Tipo;
use App\Models\Ubicacion;
use App\Support\CsvSanitizer;
use Carbon\Carbon;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ElementoController extends Controller
{
    /**
     * Construye la consulta filtrada de inventario completo reutilizable.
     */
    private function construirConsultaInventario(Request $request): Builder
    {
        $query = Elemento::with(['tipo', 'ultimoMovimiento.ubicacion', 'valoresAtributos.atributo']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->buscarIdentificador($search);
        }

        if ($request->filled('tipo')) {
            $query->whereHas('tipo', function ($q) use ($request) {
                $q->where('nombre', $request->tipo)->orWhere('id', $request->tipo);
            });
        }

        if ($request->filled('ubicacion')) {
            if ($request->ubicacion === 'prestamo_externo') {
                $query->whereHas('ultimoMovimiento', function ($q) {
                    $q->whereNotNull('fecha_prestamo')->whereNull('fecha_devolucion');
                });
            } else {
                $query->whereHas('ultimoMovimiento', function ($q) use ($request) {
                    $q->where('ubicacion_id', $request->ubicacion);
                });
            }
        }

        if ($request->filled('puesto')) {
            $puesto = trim($request->input('puesto'));
            $query->where(function ($q) use ($puesto) {
                $q->whereHas('ultimoMovimiento', fn ($mq) => $mq->where('puesto', $puesto))
                    ->orWhere('puesto', $puesto);
            });
        }

        if ($request->filled('situacion')) {
            if ($request->situacion === 'operativo' || $request->situacion === 'disponible') {
                $query->disponibles();
            } elseif ($request->situacion === 'prestado') {
                $query->prestadosActivos();
            } elseif ($request->situacion === 'baja' || $request->situacion === 'obsoleto') {
                $query->obsoletos();
            } elseif ($request->situacion === 'reparacion') {
                $query->enReparacion();
            } elseif ($request->situacion === 'limbo') {
                $query->enLimbo();
            }
        }

        if ($request->filled('anio')) {
            $query->where('anio_compra', $request->anio);
        }

        if ($request->filled('gb')) {
            $gb = $request->input('gb');
            $query->whereHas('valoresAtributos', function ($vaq) use ($gb) {
                $vaq->where('valor', 'like', "%{$gb}%");
            });
        }

        if ($request->filled('garantia')) {
            $hoy = Carbon::today()->toDateString();
            if ($request->garantia === 'vigente') {
                $query->whereNotNull('fecha_vencimiento_garantia')->where('fecha_vencimiento_garantia', '>=', $hoy);
            } elseif ($request->garantia === 'vencida') {
                $query->whereNotNull('fecha_vencimiento_garantia')->where('fecha_vencimiento_garantia', '<', $hoy);
            } elseif ($request->garantia === 'sin_datos') {
                $query->whereNull('fecha_vencimiento_garantia');
            }
        }

        return $query;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $query = $this->construirConsultaInventario($request);

        $elementos = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $tipos = Tipo::orderBy('nombre')->get();
        $ubicaciones = Ubicacion::orderBy('nombre')->get();
        $anios = Elemento::whereNotNull('anio_compra')->distinct()->orderBy('anio_compra', 'desc')->pluck('anio_compra');
        $puestos = Elemento::whereNotNull('puesto')->where('puesto', '!=', '')->distinct()->orderBy('puesto')->pluck('puesto');

        return view('elementos.index', compact('elementos', 'tipos', 'ubicaciones', 'anios', 'puestos'));
    }

    /**
     * Exportación a CSV del inventario filtrado.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->construirConsultaInventario($request);

        $columnas = ['Tipo', 'Nro LIA', 'Nro UNSJ', 'Marca', 'Modelo', 'Especificaciones / Hardware', 'Nro Serie', 'Ubicación', 'Puesto', 'Situación', 'Solicitante / Préstamo', 'Garantía', 'Año Compra', 'Observaciones'];

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Inventario_Completo_'.date('Ymd_His').'.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($query, $columnas) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, $columnas, ';');

            foreach ($query->with(['tipo', 'ultimoMovimiento.ubicacion'])->orderBy('id', 'asc')->lazy(250) as $el) {
                /** @var Elemento $el */
                /** @var Movimiento|null $u */
                $u = $el->ultimoMovimiento;
                $situacion = match ($el->estado) {
                    EstadoElemento::OPERATIVO => 'En Sala / Operativo',
                    EstadoElemento::PRESTADO => 'Prestado ('.($u?->diasPrestado() ?? 0).' d)',
                    EstadoElemento::EN_REPARACION => 'En Reparación',
                    EstadoElemento::EN_LIMBO_REUBICACION => 'En Limbo (Pendiente Reubicación)',
                    EstadoElemento::BAJA => 'Basura Tecnológica / De Baja',
                };

                $garantia = 'Sin datos';
                if ($el->fecha_vencimiento_garantia) {
                    $venc = Carbon::parse($el->fecha_vencimiento_garantia);
                    $garantia = $venc->isPast() ? 'Vencida ('.$venc->format('d/m/Y').')' : 'Vigente ('.$venc->format('d/m/Y').')';
                }

                $fila = [
                    $el->tipo?->nombre ?? 'N/A',
                    $el->nro_lia ?? '-',
                    $el->nro_unsj ?? '-',
                    $el->marca ?? '-',
                    $el->modelo ?? '-',
                    $el->especificacionesSintetizadas(false),
                    $el->nro_serie ?? '-',
                    $u?->ubicacion?->nombre ?? ($u?->esPrestamo() ? 'Préstamo Externo' : 'Sin asignar'),
                    $u?->puesto ?: ($el->puesto ?? '-'),
                    $situacion,
                    $u?->solicitante ?? '-',
                    $garantia,
                    $el->anio_compra ? (string) $el->anio_compra : '-',
                    $el->observaciones ?: ($el->descripcion_texto ?? '-'),
                ];

                fputcsv($handle, CsvSanitizer::sanitizeRow($fila), ';');
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Vista de impresión / PDF del inventario completo filtrado.
     */
    public function imprimir(Request $request): View
    {
        $query = $this->construirConsultaInventario($request);

        $atributos = ReporteController::obtenerAtributosDinamicos();
        $columnas = array_merge(
            ['Tipo', 'Nro LIA', 'Nro UNSJ', 'Marca', 'Modelo', 'Especificaciones / Hardware', 'Ubicación', 'Puesto', 'Situación'],
            $atributos,
            ['Solicitante / Préstamo', 'Garantía / Obs']
        );
        $columnasOcultasDefecto = ReporteController::obtenerColumnasOcultasDefecto($atributos);

        $filas = $query->with(['tipo', 'ultimoMovimiento.ubicacion', 'valoresAtributos.atributo'])
            ->orderBy('id', 'asc')
            ->lazy(250)
            ->map(function ($el) use ($atributos) {
                /** @var Elemento $el */
                /** @var Movimiento|null $u */
                $u = $el->ultimoMovimiento;
                $situacion = 'En Sala';
                if ($u?->esPrestamo() && ! $u?->fecha_devolucion) {
                    $situacion = 'Prestado ('.$u->diasPrestado().' d)';
                } elseif ($u?->tipo_movimiento === 'baja' || $el->tipo?->nombre === 'basura tecnologica') {
                    $situacion = 'Basura Tecnológica / De Baja';
                } elseif ($u?->esTicketAbierto()) {
                    $situacion = 'En Reparación';
                }

                $fila = [
                    $el->tipo?->nombre ?? 'N/A',
                    $el->nro_lia ?? '-',
                    $el->nro_unsj ?? '-',
                    $el->marca ?? '-',
                    $el->modelo ?? '-',
                    $el->especificacionesSintetizadas(false),
                    $u?->ubicacion?->nombre ?? ($u?->esPrestamo() ? 'Préstamo Externo' : 'Sin asignar'),
                    $u?->puesto ?: ($el->puesto ?? '-'),
                    $situacion,
                ];

                foreach ($atributos as $attr) {
                    $fila[] = $el->getValorAtributo($attr);
                }

                $fila[] = $u?->solicitante ?? '-';
                $fila[] = $el->observaciones ?: ($el->descripcion_texto ?? '-');

                return $fila;
            });

        return view('reportes.show', [
            'titulo' => 'Informe de Inventario Completo',
            'subtitulo' => 'Reporte consolidado generado a partir de los filtros activos del catálogo',
            'columnas' => $columnas,
            'filas' => $filas,
            'tipoReporte' => 'inventario-completo',
            'request' => $request,
            'columnasOcultasIniciales' => $request->has('columnas_ocultas')
                ? array_filter(array_map('trim', explode(',', (string) $request->input('columnas_ocultas'))))
                : $columnasOcultasDefecto,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (! auth()->user()?->canManageElementos()) {
            abort(403, 'Acceso restringido a administradores de inventario (asset_admin).');
        }

        $tipos = Tipo::with('atributos')->orderBy('nombre')->get();
        $ubicaciones = Ubicacion::orderBy('nombre')->get();

        return view('elementos.create', compact('tipos', 'ubicaciones'));
    }

    /**
     * Store a newly created resource in storage and guarantee initial movement with ACID atomicity.
     */
    public function store(StoreElementoRequest $request): RedirectResponse
    {
        if (! auth()->user()?->canManageElementos()) {
            abort(403, 'Acceso restringido a administradores de inventario (asset_admin).');
        }

        $validated = $request->validated();

        $elemento = DB::transaction(function () use ($request, $validated) {
            $cleanLia = Elemento::normalizarIdentificador($validated['nro_lia'] ?? null);
            $cleanUnsj = Elemento::normalizarIdentificador($validated['nro_unsj'] ?? null);

            $atributosAdHoc = Elemento::parsearAtributosAdHoc(
                $request->input('ad_hoc_keys', $request->input('descripcion_keys', [])),
                $request->input('ad_hoc_values', $request->input('descripcion_values', []))
            );

            $elemento = Elemento::create([
                'nro_lia' => $cleanLia,
                'nro_unsj' => $cleanUnsj,
                'tipo_id' => $validated['tipo_id'],
                'marca' => $validated['marca'] ?? null,
                'modelo' => $validated['modelo'] ?? null,
                'nro_serie' => $validated['nro_serie'] ?? null,
                'anio_compra' => $validated['anio_compra'] ?? null,
                'puesto' => $validated['puesto'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'cantidad' => $validated['cantidad'],
                'fecha_adquisicion' => $validated['fecha_adquisicion'] ?? now()->toDateString(),
                'fecha_vencimiento_garantia' => $validated['fecha_vencimiento_garantia'] ?? null,
            ]);

            // Sincronizar atributos técnicos dinámicos y ad-hoc en tabla pivot relacional
            $atributos = (array) $request->input('atributos', []);
            $elemento->sincronizarAtributosTecnicos($atributos, $atributosAdHoc);

            // GARANTIZAR MOVIMIENTO INICIAL AUTOMÁTICO
            $defaultUbicacion = Ubicacion::where('nombre', 'Armario de HW')->first() ?? Ubicacion::first();
            $ubicacionId = ! empty($validated['ubicacion_id']) ? $validated['ubicacion_id'] : $defaultUbicacion->id;

            Movimiento::create([
                'elemento_id' => $elemento->id,
                'tipo_movimiento' => 'interno',
                'ubicacion_id' => $ubicacionId,
                'puesto' => $validated['puesto'] ?? null,
                'user_id' => auth()->id() ?? throw new AuthenticationException('Usuario no autenticado.'),
                'fecha' => now(),
                'comentario' => 'Alta inicial del elemento en el inventario',
            ]);

            return $elemento;
        });

        return redirect()->route('elementos.show', $elemento->id)
            ->with('success', 'Elemento dado de alta exitosamente con su movimiento inicial registrado.');
    }

    /**
     * Display the specified resource in Dual-Pane inspector.
     */
    public function show(Elemento $elemento): View
    {
        $elemento->load([
            'tipo.atributos',
            'valoresAtributos.atributo',
            'ultimoMovimiento.ubicacion',
            'movimientos.ubicacion',
            'movimientos.usuario',
            'movimientos.ticket',
            'ticketsVinculados.ubicacion',
            'ticketsVinculados.usuario',
            'ticketsVinculados.ambitoTicket',
            'ticketsVinculados.comentarios.usuario',
        ]);

        // Separar movimientos físicos de tickets, e incluir tickets secundarios vinculados por pivot
        $movimientosFisicos = $elemento->movimientos->filter(fn ($m) => ! $m->esTicket())->values();

        $ticketsPivot = $elemento->ticketsVinculados;
        $idsPivot = $ticketsPivot->pluck('id')->all();

        // Respaldo para tickets legados que no tuvieran fila en ticket_elementos
        $ticketsLegados = $elemento->movimientos
            ->filter(fn ($m) => $m->esTicket() && ! in_array($m->id, $idsPivot, true))
            ->each(function ($t) {
                $t->setAttribute('rol_en_ticket_fallback', 'primario');
            });

        $ticketsAsociados = $ticketsPivot->concat($ticketsLegados)->sortByDesc('id')->values();

        // Línea de tiempo unificada (movimientos físicos + todos los tickets primarios y secundarios)
        $eventosTimeline = $movimientosFisicos->concat($ticketsAsociados)->sortByDesc('id')->values();

        // Historial de estados inferido cronológicamente desde los movimientos del activo
        $historialEstados = $elemento->movimientos->sortBy('id')->values()->map(function ($m) use ($elemento) {
            $estadoLabel = 'Operativo';
            $estadoBadge = 'bg-emerald-100 text-emerald-800 border-emerald-300';

            if ($m->tipo_movimiento === 'baja' || $m->estado_ticket === 'baja') {
                $estadoLabel = 'De Baja / Basura Tec.';
                $estadoBadge = 'bg-rose-100 text-rose-800 border-rose-300';
            } elseif ($m->tipo_movimiento === 'reparacion' && in_array($m->estado_ticket, ['abierto', 'en_proceso', 'solucionado', null, ''], true)) {
                $estadoLabel = 'En Reparación';
                $estadoBadge = 'bg-amber-100 text-amber-900 border-amber-300';
            } elseif ($m->esPrestamo() && empty($m->fecha_devolucion)) {
                $estadoLabel = 'Prestado';
                $estadoBadge = 'bg-amber-100 text-amber-900 border-amber-300';
            } elseif ($m->tipo_movimiento === 'limbo_reubicacion' || ($m->ubicacion && ! $m->ubicacion->activa)) {
                $estadoLabel = 'En Limbo';
                $estadoBadge = 'bg-slate-100 text-slate-800 border-slate-300';
            }

            if ($elemento->tipo?->nombre === 'basura tecnologica') {
                $estadoLabel = 'De Baja / Basura Tec.';
                $estadoBadge = 'bg-rose-100 text-rose-800 border-rose-300';
            }

            return [
                'fecha' => $m->fecha ?? $m->created_at,
                'estado' => $estadoLabel,
                'badge_class' => $estadoBadge,
                'motivo' => $m->esTicket() ? ($m->titulo_display) : ($m->comentario ?: ucfirst($m->tipo_movimiento)),
                'ubicacion' => $m->ubicacion?->nombre ?? '-',
                'usuario' => $m->usuario?->nombre ?? 'Sistema',
            ];
        })->reverse()->values();

        return view('elementos.show', compact(
            'elemento',
            'movimientosFisicos',
            'ticketsAsociados',
            'eventosTimeline',
            'historialEstados'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Elemento $elemento): View
    {
        if (! auth()->user()?->canManageElementos()) {
            abort(403, 'Acceso restringido a administradores de inventario (asset_admin).');
        }

        $elemento->load('valoresAtributos');
        $tipos = Tipo::with('atributos')->orderBy('nombre')->get();

        return view('elementos.edit', compact('elemento', 'tipos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateElementoRequest $request, Elemento $elemento): RedirectResponse
    {
        if (! auth()->user()?->canManageElementos()) {
            abort(403, 'Acceso restringido a administradores de inventario (asset_admin).');
        }

        $validated = $request->validated();

        $cleanLia = Elemento::normalizarIdentificador($validated['nro_lia'] ?? null);
        $cleanUnsj = Elemento::normalizarIdentificador($validated['nro_unsj'] ?? null);

        $atributosAdHoc = Elemento::parsearAtributosAdHoc(
            $request->input('ad_hoc_keys', $request->input('descripcion_keys', [])),
            $request->input('ad_hoc_values', $request->input('descripcion_values', []))
        );

        $elemento->update([
            'nro_lia' => $cleanLia,
            'nro_unsj' => $cleanUnsj,
            'tipo_id' => $validated['tipo_id'],
            'marca' => $validated['marca'] ?? null,
            'modelo' => $validated['modelo'] ?? null,
            'nro_serie' => $validated['nro_serie'] ?? null,
            'anio_compra' => $validated['anio_compra'] ?? null,
            'puesto' => $validated['puesto'] ?? null,
            'observaciones' => $validated['observaciones'] ?? null,
            'cantidad' => $validated['cantidad'],
            'fecha_adquisicion' => $validated['fecha_adquisicion'] ?? null,
            'fecha_vencimiento_garantia' => $validated['fecha_vencimiento_garantia'] ?? null,
        ]);

        // Sincronizar atributos técnicos dinámicos y ad-hoc en tabla pivot relacional
        $atributos = (array) $request->input('atributos', []);
        $elemento->sincronizarAtributosTecnicos($atributos, $atributosAdHoc);

        return redirect()->route('elementos.show', $elemento->id)
            ->with('success', 'Ficha del elemento actualizada con éxito.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Elemento $elemento): RedirectResponse
    {
        if (! auth()->user()?->canManageElementos()) {
            abort(403, 'Acceso restringido a administradores de inventario.');
        }

        $elemento->deleted_by = auth()->id();
        $elemento->saveQuietly();
        $elemento->delete();

        return redirect()->route('elementos.index')
            ->with('success', 'Elemento archivado y retirado del catálogo activo correctamente.');
    }
}
