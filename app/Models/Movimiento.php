<?php

namespace App\Models;

use App\Presenters\MovimientoPresenter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Movimiento extends Model
{
    use HasFactory;

    protected $table = 'movimientos';

    public $timestamps = false;

    protected $fillable = [
        'elemento_id',
        'tipo_movimiento',
        'estado_ticket',
        'titulo',
        'ambito_ticket_id',
        'ubicacion_id',
        'puesto',
        'user_id',
        'fecha',
        'solicitante',
        'fecha_prestamo',
        'fecha_devolucion',
        'correccion_de_id',
        'ticket_id',
        'comentario',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::creating(function ($movimiento) {
            if (empty($movimiento->created_at)) {
                $movimiento->created_at = now();
            }
        });

        static::updating(function ($movimiento) {
            $dirtyKeys = array_keys($movimiento->getDirty());
            // Únicamente se tolera actualizar fecha_devolucion y estado_ticket al registrar check-in o cierre de ticket
            if (array_diff($dirtyKeys, ['fecha_devolucion', 'estado_ticket'])) {
                throw new \LogicException('Los movimientos del inventario son inmutables por política estricta de auditoría. Para enmendar datos de un movimiento previo, registre un movimiento de corrección.');
            }
        });

        static::deleting(function ($movimiento) {
            throw new \LogicException('Está terminantemente prohibido eliminar movimientos históricos del inventario por política de auditoría y trazabilidad forense.');
        });
    }

    protected $casts = [
        'fecha' => 'datetime',
        'fecha_prestamo' => 'date',
        'fecha_devolucion' => 'date',
        'created_at' => 'datetime',
    ];

    /**
     * Registra un nuevo movimiento de enmienda / corrección enlazado auditadamente a este movimiento.
     */
    public function crearEnmienda(array $datos, int $usuarioId, string $motivo): self
    {
        return DB::transaction(function () use ($datos, $usuarioId, $motivo) {
            $comentario = "ENMIENDA / CORRECCIÓN de Movimiento #{$this->id}: {$motivo}";
            if (! empty($datos['comentario'])) {
                $comentario .= " | {$datos['comentario']}";
            }

            $enmienda = static::create([
                'elemento_id' => $this->elemento_id,
                'tipo_movimiento' => $this->tipo_movimiento,
                'estado_ticket' => array_key_exists('estado_ticket', $datos) ? $datos['estado_ticket'] : $this->estado_ticket,
                'ticket_id' => array_key_exists('ticket_id', $datos) ? $datos['ticket_id'] : $this->ticket_id,
                'ubicacion_id' => $datos['ubicacion_id'] ?? $this->ubicacion_id,
                'puesto' => array_key_exists('puesto', $datos) ? $datos['puesto'] : $this->puesto,
                'user_id' => $usuarioId,
                'fecha' => now(),
                'solicitante' => array_key_exists('solicitante', $datos) ? $datos['solicitante'] : $this->solicitante,
                'fecha_prestamo' => $this->fecha_prestamo,
                'fecha_devolucion' => $this->fecha_devolucion,
                'correccion_de_id' => $this->id,
                'comentario' => $comentario,
            ]);

            // Si se enmienda un préstamo que aún estaba abierto, cerrar el original
            // para que no quede duplicado como préstamo activo fantasma (I6)
            if ($this->esPrestamo() && $this->fecha_devolucion === null) {
                $this->update([
                    'fecha_devolucion' => $this->fecha_prestamo ?: now()->toDateString(),
                ]);
            }

            return $enmienda;
        });
    }

    public function correccionDe(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'correccion_de_id');
    }

    public function correcciones(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'correccion_de_id');
    }

    public function esCorreccion(): bool
    {
        return ! is_null($this->correccion_de_id);
    }

    public function elemento(): BelongsTo
    {
        return $this->belongsTo(Elemento::class, 'elemento_id');
    }

    public function ambitoTicket(): BelongsTo
    {
        return $this->belongsTo(AmbitoTicket::class, 'ambito_ticket_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'user_id');
    }

    public function presenter(): MovimientoPresenter
    {
        return new MovimientoPresenter($this);
    }

    public function esPrestamo(): bool
    {
        return $this->tipo_movimiento === 'externo_prestamo' || ! empty($this->fecha_prestamo);
    }

    public function diasPrestado(): ?int
    {
        if (! $this->fecha_prestamo) {
            return null;
        }
        $fin = $this->fecha_devolucion ? Carbon::parse($this->fecha_devolucion) : Carbon::now();

        return (int) Carbon::parse($this->fecha_prestamo)->diffInDays($fin);
    }

    public function scopePrestadosActivos(Builder $query): Builder
    {
        return $query->whereNotNull('fecha_prestamo')
            ->whereNull('fecha_devolucion')
            ->whereDoesntHave('correcciones');
    }

    public function adjuntos(): HasMany
    {
        return $this->hasMany(MovimientoAdjunto::class, 'movimiento_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'ticket_id');
    }

    public function resoluciones(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'ticket_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(TicketComentario::class, 'ticket_id')->orderBy('id', 'asc');
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'ticket_areas', 'ticket_id', 'area_id')
            ->withPivot('user_id', 'created_at');
    }

    public function elementosVinculados(): BelongsToMany
    {
        return $this->belongsToMany(Elemento::class, 'ticket_elementos', 'ticket_id', 'elemento_id')
            ->withPivot(['rol', 'movimiento_id', 'observacion', 'created_at']);
    }

    public function elementosPrimarios(): BelongsToMany
    {
        return $this->elementosVinculados()->wherePivot('rol', 'primario');
    }

    public function elementosSecundarios(): BelongsToMany
    {
        return $this->elementosVinculados()->wherePivot('rol', 'secundario');
    }

    /**
     * Vincula un activo al ticket con rol 'primario' o 'secundario' sin degradar un vínculo primario existente.
     */
    public function vincularElemento(int|Elemento $elemento, string $rol = 'secundario', ?int $movimientoId = null, ?string $observacion = null): void
    {
        $elementoId = $elemento instanceof Elemento ? $elemento->id : $elemento;
        $existente = TicketElemento::where('ticket_id', $this->id)
            ->where('elemento_id', $elementoId)
            ->first();

        if ($existente) {
            if ($existente->rol === 'primario' && $rol === 'secundario') {
                return;
            }
            $existente->update(array_filter([
                'rol' => $rol,
                'movimiento_id' => $movimientoId,
                'observacion' => $observacion,
            ], fn ($v) => $v !== null));

            return;
        }

        TicketElemento::create([
            'ticket_id' => $this->id,
            'elemento_id' => $elementoId,
            'rol' => $rol,
            'movimiento_id' => $movimientoId,
            'observacion' => $observacion,
            'created_at' => now(),
        ]);
    }

    /**
     * Retorna el último comentario marcado como solución técnica en el ticket.
     */
    public function getSolucionMarcadaAttribute(): ?TicketComentario
    {
        $comentarios = $this->relationLoaded('comentarios')
            ? $this->comentarios
            : $this->comentarios()->get();

        return $comentarios
            ->filter(fn (TicketComentario $c) => $c->es_solucion || $c->tipo === 'solucion_propuesta')
            ->last();
    }

    public function esReparacion(): bool
    {
        return $this->tipo_movimiento === 'reparacion';
    }

    public function esTicket(): bool
    {
        return $this->tipo_movimiento === 'reparacion';
    }

    public function esTicketGeneral(): bool
    {
        return $this->esTicket() && is_null($this->elemento_id);
    }

    public function getTituloDisplayAttribute(): string
    {
        if (! empty($this->titulo)) {
            return $this->titulo;
        }

        if ($this->esTicketGeneral()) {
            return 'Incidencia en '.($this->ambitoTicket?->nombre ?? 'Infraestructura General');
        }

        if ($this->elemento) {
            $nro = $this->elemento->nro_lia ?: ($this->elemento->nro_unsj ?: 'Activo #'.$this->elemento->id);
            $tipo = $this->elemento->tipo?->nombre ? ucfirst($this->elemento->tipo->nombre) : 'Equipo';

            return "Avería en {$tipo} {$nro} ({$this->elemento->marca} {$this->elemento->modelo})";
        }

        return 'Ticket #'.$this->id;
    }

    public function esBaja(): bool
    {
        return $this->tipo_movimiento === 'baja';
    }

    public function esTicketAbierto(): bool
    {
        return $this->tipo_movimiento === 'reparacion' && in_array($this->estado_ticket, ['abierto', 'en_proceso', 'solucionado', null, '']);
    }

    public function esTicketCerrado(): bool
    {
        return $this->tipo_movimiento === 'reparacion' && in_array($this->estado_ticket, ['cerrado', 'resuelto', 'baja']);
    }

    public function scopeTicketsAbiertos(Builder $query): Builder
    {
        return $query->where('tipo_movimiento', 'reparacion')
            ->where(function ($q) {
                $q->whereNull('estado_ticket')
                    ->orWhereIn('estado_ticket', ['abierto', 'en_proceso', 'solucionado']);
            });
    }

    public function scopeTickets(Builder $query): Builder
    {
        return $query->where('tipo_movimiento', 'reparacion');
    }

    public function scopeBajas(Builder $query): Builder
    {
        return $query->where('tipo_movimiento', 'baja');
    }

    public function scopeInternos(Builder $query): Builder
    {
        return $query->where('tipo_movimiento', 'interno');
    }
}
