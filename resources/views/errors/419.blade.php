@extends('errors.layout')

@section('error_code', '419')
@section('error_kicker', 'Sesión Expirada')
@section('error_title', 'El formulario o la sesión caducó')

@section('error_icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
@endsection

@section('error_message', 'Por seguridad, el token de verificación de la página expiró tras un período de inactividad.')
@section('error_hint', 'Volvé atrás, recargá la página e intentá enviar la operación nuevamente.')
