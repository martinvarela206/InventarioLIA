@extends('errors.layout')

@section('error_code', '403')
@section('error_kicker', 'Acceso Restringido')
@section('error_title', 'Permisos insuficientes')

@section('error_icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
    </svg>
@endsection

@section('error_message')
    @php
        $mensajeSeguro = (isset($exception) && $exception->getMessage() !== '')
            ? $exception->getMessage()
            : 'Su usuario no cuenta con los permisos necesarios para acceder a esta función.';
    @endphp
    {{ $mensajeSeguro }}
@endsection

@section('error_hint', 'Si necesitás realizar esta operación, solicitá la asignación del rol correspondiente a un Administrador de Usuarios.')
