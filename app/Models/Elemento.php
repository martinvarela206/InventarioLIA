<?php

namespace App\Models;

use App\Enums\EstadoElemento;
use App\Presenters\ElementoPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Elemento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'elementos';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nro_lia',
        'nro_unsj',
        'tipo_id',
        'marca',
        'modelo',
        'nro_serie',
        'anio_compra',
        'puesto',
        'observaciones',
        'cantidad',
        'fecha_adquisicion',
        'fecha_vencimiento_garantia',
        'deleted_by',
    ];

    protected $casts = [
        'fecha_adquisicion' => 'date',
        'fecha_vencimiento_garantia' => 'date',
        'anio_compra' => 'integer',
        'cantidad' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'deleted_by');
    }

    /**
     * Normaliza un identificador patrimonial (LIA o UNSJ), convirtiendo strings vacíos,
     * guiones o variantes 'S/N' en NULL de forma estandarizada.
     */
    public static function normalizarIdentificador(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $limpio = trim($valor);

        return ($limpio === '' || strtoupper($limpio) === 'S/N' || $limpio === '-') ? null : $limpio;
    }

    /**
     * Transforma arrays paralelos de claves y valores de formulario en un array asociativo limpio para campos ad-hoc.
     */
    public static function parsearAtributosAdHoc(array $keys = [], array $values = []): array
    {
        $adHoc = [];
        foreach ($keys as $i => $k) {
            $k = trim((string) $k);
            $v = isset($values[$i]) ? trim((string) $values[$i]) : '';
            if ($k !== '' && $v !== '') {
                $adHoc[$k] = $v;
            }
        }

        return $adHoc;
    }

    /**
     * Alias de compatibilidad transicional hacia parsearAtributosAdHoc.
     */
    public static function parsearDescripcion(array $keys = [], array $values = []): array
    {
        return static::parsearAtributosAdHoc($keys, $values);
    }

    protected static function booted(): void
    {
        static::saving(function ($elemento) {
            $elemento->nro_lia = static::normalizarIdentificador($elemento->nro_lia);
            $elemento->nro_unsj = static::normalizarIdentificador($elemento->nro_unsj);
        });
    }

    /**
     * Sincroniza los atributos técnicos en la tabla relacional normalizada elemento_atributo_valor,
     * soportando tanto atributos predefinidos por ID como campos dinámicos ad-hoc por nombre.
     *
     * @param  array<int|string, string|null>  $atributos  [atributo_id => valor]
     * @param  array<string, string|null>  $atributosAdHoc  [nombre_atributo => valor]
     */
    public function sincronizarAtributosTecnicos(array $atributos = [], array $atributosAdHoc = []): void
    {
        // 1. Atributos predefinidos por ID de catálogo
        foreach ($atributos as $attrId => $valor) {
            $valLimpio = trim((string) $valor);

            if ($valLimpio !== '') {
                ElementoAtributoValor::updateOrCreate(
                    ['elemento_id' => $this->id, 'atributo_id' => $attrId],
                    ['valor' => $valLimpio]
                );
            } else {
                ElementoAtributoValor::where('elemento_id', $this->id)
                    ->where('atributo_id', $attrId)
                    ->delete();
            }
        }

        // 2. Atributos ad-hoc dinámicos por nombre
        foreach ($atributosAdHoc as $nombre => $valor) {
            $nombreLimpio = trim((string) $nombre);
            $valLimpio = trim((string) $valor);

            if ($nombreLimpio !== '') {
                $attr = Atributo::firstOrCreateNormalizado($nombreLimpio);

                if ($valLimpio !== '') {
                    ElementoAtributoValor::updateOrCreate(
                        ['elemento_id' => $this->id, 'atributo_id' => $attr->id],
                        ['valor' => $valLimpio]
                    );
                } else {
                    ElementoAtributoValor::where('elemento_id', $this->id)
                        ->where('atributo_id', $attr->id)
                        ->delete();
                }
            }
        }

        $this->unsetRelation('valoresAtributos');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(Tipo::class, 'tipo_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'elemento_id')->orderBy('id', 'desc');
    }

    public function ultimoMovimiento(): HasOne
    {
        return $this->hasOne(Movimiento::class, 'elemento_id')->latestOfMany('id');
    }

    public function ticketsVinculados(): BelongsToMany
    {
        return $this->belongsToMany(Movimiento::class, 'ticket_elementos', 'elemento_id', 'ticket_id')
            ->withPivot(['rol', 'movimiento_id', 'observacion', 'created_at'])
            ->orderBy('movimientos.id', 'desc');
    }

    public function ticketsPrimarios(): BelongsToMany
    {
        return $this->ticketsVinculados()->wherePivot('rol', 'primario');
    }

    public function ticketsSecundarios(): BelongsToMany
    {
        return $this->ticketsVinculados()->wherePivot('rol', 'secundario');
    }

    public function valoresAtributos(): HasMany
    {
        return $this->hasMany(ElementoAtributoValor::class, 'elemento_id')->with('atributo');
    }

    /**
     * Obtiene el valor formateado de un atributo técnico específico (vía relación o JSON).
     */
    public function getValorAtributo(string $nombreAtributo): string
    {
        $nomLower = mb_strtolower(trim($nombreAtributo));

        if ($this->relationLoaded('valoresAtributos') || $this->valoresAtributos()->exists()) {
            foreach ($this->valoresAtributos as $va) {
                if ($va->atributo && mb_strtolower(trim($va->atributo->nombre)) === $nomLower) {
                    $val = trim((string) $va->valor);
                    if ($val !== '') {
                        $unidad = '';
                        if ($va->atributo->unidad_medida) {
                            $u = trim($va->atributo->unidad_medida);
                            if (! str_ends_with(strtoupper($val), strtoupper($u))) {
                                $unidad = ' '.$u;
                            }
                        }

                        return $val.$unidad;
                    }
                }
            }
        }

        return '-';
    }

    public function presenter(): ElementoPresenter
    {
        return new ElementoPresenter($this);
    }

    /**
     * Columna compuesta que sintetiza de forma compacta y visual las especificaciones
     * técnicas de hardware (ej: "i5-10400 | 16 GB | 480 GB SSD").
     */
    public function especificacionesSintetizadas(bool $conHtml = false): string
    {
        $partes = [];
        $ordenClaves = ['procesador', 'cpu', 'ram', 'memoria', 'disco', 'capacidad', 'almacenamiento', 'potencia', 'pulgadas', 'resolucion', 'resolución', 'velocidad', 'puertos'];

        $datos = [];
        if ($this->relationLoaded('valoresAtributos') || $this->valoresAtributos()->exists()) {
            foreach ($this->valoresAtributos as $va) {
                $nom = $va->atributo?->nombre;
                if ($nom && trim((string) $va->valor) !== '') {
                    $valLimpio = trim((string) $va->valor);
                    $unidad = '';
                    if ($va->atributo?->unidad_medida) {
                        $u = trim($va->atributo->unidad_medida);
                        if (! str_ends_with(strtoupper($valLimpio), strtoupper($u))) {
                            $unidad = ' '.$u;
                        }
                    }
                    $datos[mb_strtolower(trim($nom))] = [
                        'label' => trim($nom),
                        'valor' => $valLimpio.$unidad,
                    ];
                }
            }
        }

        if (is_array($this->descripcion)) {
            foreach ($this->descripcion as $key => $val) {
                $valStr = trim((string) $val);
                if ($valStr !== '' && $valStr !== '-') {
                    $keyLower = mb_strtolower(trim((string) $key));
                    if (! isset($datos[$keyLower])) {
                        $datos[$keyLower] = [
                            'label' => is_string($key) ? trim((string) $key) : '',
                            'valor' => $valStr,
                        ];
                    }
                }
            }
        }

        // Ordenar según ordenClaves prioritario y luego las restantes
        $clavesOrdenadas = [];
        foreach ($ordenClaves as $k) {
            if (isset($datos[$k])) {
                $clavesOrdenadas[$k] = $datos[$k];
                unset($datos[$k]);
            }
        }
        foreach ($datos as $k => $d) {
            $clavesOrdenadas[$k] = $d;
        }

        foreach ($clavesOrdenadas as $k => $item) {
            $val = $item['valor'];
            $label = $item['label'];

            if (in_array($k, ['procesador', 'cpu'])) {
                $partes[] = $val;
            } elseif (in_array($k, ['ram', 'memoria'])) {
                $partes[] = (stripos($val, 'gb') !== false || stripos($val, 'mb') !== false) ? $val : "{$val} RAM";
            } elseif (in_array($k, ['disco', 'capacidad', 'almacenamiento'])) {
                $partes[] = (stripos($val, 'ssd') !== false || stripos($val, 'hdd') !== false || stripos($val, 'disco') !== false || stripos($val, 'gb') !== false || stripos($val, 'tb') !== false)
                    ? $val
                    : "{$val} Disco";
            } else {
                $partes[] = (! empty($label) && ! is_numeric($label)) ? "{$label}: {$val}" : $val;
            }
        }

        if (empty($partes)) {
            if (! empty($this->observaciones) && $this->observaciones !== '-') {
                return $this->observaciones;
            }

            return '-';
        }

        if ($conHtml) {
            return collect($partes)->map(function ($p) {
                return '<span class="inline-block bg-gray-100 text-gray-800 text-[11px] font-mono font-medium px-1.5 py-0.5 rounded border border-gray-200">'.e($p).'</span>';
            })->implode(' ');
        }

        return implode(' | ', $partes);
    }

    public function getDescripcionTextoAttribute(): string
    {
        if ($this->valoresAtributos->isNotEmpty()) {
            return $this->valoresAtributos->map(function ($va) {
                $nom = $va->atributo?->nombre ?? 'Dato';
                $unidad = $va->atributo?->unidad_medida ? ' '.$va->atributo->unidad_medida : '';

                return "{$nom}: {$va->valor}{$unidad}";
            })->implode(' | ');
        }

        return '';
    }

    /**
     * Fuente Única de Verdad para el estado canónico de un activo en el inventario.
     */
    public function getEstadoAttribute(): EstadoElemento
    {
        if ($this->tipo?->nombre === 'basura tecnologica') {
            return EstadoElemento::BAJA;
        }

        /** @var Movimiento|null $ultimo */
        $ultimo = $this->ultimoMovimiento;
        if (! $ultimo) {
            return EstadoElemento::OPERATIVO;
        }

        if ($ultimo->tipo_movimiento === 'baja' || $ultimo->estado_ticket === 'baja') {
            return EstadoElemento::BAJA;
        }

        if ($ultimo->tipo_movimiento === 'reparacion' && in_array($ultimo->estado_ticket, ['abierto', 'solucionado', null, ''])) {
            return EstadoElemento::EN_REPARACION;
        }

        if ($ultimo->esPrestamo() && empty($ultimo->fecha_devolucion)) {
            return EstadoElemento::PRESTADO;
        }

        if ($ultimo->tipo_movimiento === 'limbo_reubicacion' || ($ultimo->ubicacion && ! $ultimo->ubicacion->activa)) {
            return EstadoElemento::EN_LIMBO_REUBICACION;
        }

        return EstadoElemento::OPERATIVO;
    }

    // --- QUERY SCOPES SEMÁNTICOS (SNIPE-IT PATTERN) ---

    public function scopePrestados(Builder $query): Builder
    {
        return $this->scopePrestadosActivos($query);
    }

    public function scopeBajas(Builder $query): Builder
    {
        return $query->where(function ($sub) {
            $sub->whereHas('tipo', fn ($tq) => $tq->where('nombre', 'basura tecnologica'))
                ->orWhereHas('ultimoMovimiento', fn ($mq) => $mq->where('tipo_movimiento', 'baja')->orWhere('estado_ticket', 'baja'));
        });
    }

    /**
     * Scope para precargar de manera óptima las relaciones requeridas por el accessor de estado canónico.
     */
    public function scopeConEstado(Builder $query): Builder
    {
        return $query->with([
            'tipo',
            'ultimoMovimiento.ubicacion',
        ]);
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $this->scopeOperativos($query);
    }

    public function scopeOperativos(Builder $query): Builder
    {
        return $query->whereDoesntHave('tipo', function ($tq) {
            $tq->where('nombre', 'basura tecnologica');
        })->whereHas('ultimoMovimiento', function ($q) {
            $q->where(function ($sub) {
                $sub->whereNull('fecha_prestamo')
                    ->orWhereNotNull('fecha_devolucion');
            })
                ->whereNotIn('tipo_movimiento', ['baja', 'limbo_reubicacion'])
                ->where(function ($sub) {
                    $sub->where('tipo_movimiento', '!=', 'reparacion')
                        ->orWhere('estado_ticket', 'resuelto');
                })
                ->whereHas('ubicacion', function ($uq) {
                    $uq->where('activa', true);
                });
        });
    }

    public function scopePrestadosActivos(Builder $query): Builder
    {
        return $query->whereHas('ultimoMovimiento', function ($q) {
            $q->whereNotNull('fecha_prestamo')
                ->whereNull('fecha_devolucion');
        });
    }

    public function scopeEnLimbo(Builder $query): Builder
    {
        return $query->whereDoesntHave('tipo', function ($tq) {
            $tq->where('nombre', 'basura tecnologica');
        })->whereHas('ultimoMovimiento', function ($mq) {
            $mq->whereNotIn('tipo_movimiento', ['baja'])
                ->where(function ($sub) {
                    $sub->where('tipo_movimiento', 'limbo_reubicacion')
                        ->orWhereHas('ubicacion', function ($uq) {
                            $uq->where('activa', false);
                        });
                });
        });
    }

    public function scopeEnUbicacion(Builder $query, int|string $ubicacionId, ?string $puesto = null): Builder
    {
        return $query->whereHas('ultimoMovimiento', function ($q) use ($ubicacionId, $puesto) {
            $q->where('ubicacion_id', $ubicacionId);
            if ($puesto !== null && $puesto !== '') {
                $q->where('puesto', $puesto);
            }
        });
    }

    public function scopeObsoletos(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereHas('ultimoMovimiento', function ($mq) {
                $mq->where('tipo_movimiento', 'baja')
                    ->orWhere('estado_ticket', 'baja');
            })->orWhereHas('tipo', function ($tq) {
                $tq->where('nombre', 'basura tecnologica');
            });
        });
    }

    public function scopeEnReparacion(Builder $query): Builder
    {
        return $query->whereHas('ultimoMovimiento', function ($mq) {
            $mq->where('tipo_movimiento', 'reparacion')
                ->where(function ($sub) {
                    $sub->whereNull('estado_ticket')
                        ->orWhereIn('estado_ticket', ['abierto', 'solucionado']);
                });
        });
    }

    public function scopeBuscarIdentificador(Builder $query, string $term): Builder
    {
        $term = trim($term);

        return $query->where(function ($q) use ($term) {
            $q->where('nro_lia', 'LIKE', "%{$term}%")
                ->orWhere('nro_unsj', 'LIKE', "%{$term}%")
                ->orWhere('marca', 'LIKE', "%{$term}%")
                ->orWhere('modelo', 'LIKE', "%{$term}%")
                ->orWhere('nro_serie', 'LIKE', "%{$term}%")
                ->orWhere('puesto', 'LIKE', "%{$term}%")
                ->orWhere('observaciones', 'LIKE', "%{$term}%")
                ->orWhere('descripcion', 'LIKE', "%{$term}%")
                ->orWhere('anio_compra', 'LIKE', "%{$term}%")
                ->orWhereHas('tipo', function ($tq) use ($term) {
                    $tq->where('nombre', 'LIKE', "%{$term}%");
                })
                ->orWhereHas('valoresAtributos', function ($vaq) use ($term) {
                    $vaq->where('valor', 'LIKE', "%{$term}%");
                })
                ->orWhereHas('ultimoMovimiento', function ($mq) use ($term) {
                    $mq->where('solicitante', 'LIKE', "%{$term}%")
                        ->orWhere('comentario', 'LIKE', "%{$term}%")
                        ->orWhere('puesto', 'LIKE', "%{$term}%")
                        ->orWhereHas('ubicacion', function ($uq) use ($term) {
                            $uq->where('nombre', 'LIKE', "%{$term}%");
                        });
                });
        });
    }
}
