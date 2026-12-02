@extends('errors.layout')

@section('error_code', '404')
@section('error_kicker', 'Recurso no disponible')
@section('error_title', 'Página o registro no encontrado')

@section('error_icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
    </svg>
@endsection

@section('error_message', 'La dirección solicitada o el registro buscado no existe o ya no se encuentra disponible.')
@section('error_hint', 'Verificá que el enlace sea correcto o regresá al panel principal para continuar operando.')
