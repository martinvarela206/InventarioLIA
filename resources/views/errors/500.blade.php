@extends('errors.layout')

@section('error_code', '500')
@section('error_kicker', 'Error Interno')
@section('error_title', 'Ocurrió un inconveniente inesperado')

@section('error_icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
@endsection

@section('error_message', 'El sistema no pudo completar la operación en este momento debido a un error interno.')
@section('error_hint', 'Intentá nuevamente en unos instantes. Si el problema persiste, comunicate con el equipo técnico del LIA.')
