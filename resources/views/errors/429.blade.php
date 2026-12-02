@extends('errors.layout')

@section('error_code', '429')
@section('error_kicker', 'Protección de Seguridad')
@section('error_title', 'Demasiados intentos en poco tiempo')

@section('error_icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
    </svg>
@endsection

@section('error_message', 'Se realizaron demasiadas solicitudes seguidas. Esperá un minuto antes de volver a intentarlo.')
