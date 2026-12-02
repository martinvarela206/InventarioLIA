@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto my-8 px-4">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <!-- Cabecera visual -->
        <div class="bg-gradient-to-r from-amber-50 to-amber-100/60 border-b border-amber-200/70 px-6 py-5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-[#fbc101] text-black flex items-center justify-center shadow-xs shrink-0">
                    @yield('error_icon')
                </div>
                <div>
                    <span class="text-[11px] font-black uppercase tracking-widest text-amber-800 block">
                        @yield('error_kicker', 'Aviso del Sistema')
                    </span>
                    <h1 class="text-xl font-black text-gray-900 leading-tight">
                        @yield('error_title')
                    </h1>
                </div>
            </div>
            <span class="px-3 py-1 rounded-xl bg-gray-900 text-[#fbc101] font-mono text-sm font-black shrink-0">
                HTTP @yield('error_code')
            </span>
        </div>

        <!-- Mensaje principal -->
        <div class="p-6 space-y-5">
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-sm text-gray-800 leading-relaxed font-medium">
                @yield('error_message')
            </div>

            @hasSection('error_hint')
                <p class="text-xs text-gray-500 leading-relaxed">
                    @yield('error_hint')
                </p>
            @endif

            <!-- Acciones de navegación -->
            <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <button type="button" onclick="window.history.back()" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 font-bold px-4 py-2.5 rounded-xl text-xs transition-all shadow-2xs">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Volver atrás</span>
                </button>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ Auth::user()->hasActivePermissions() ? route('dashboard.index') : route('bienvenida') }}" class="inline-flex items-center gap-2 bg-[#fbc101] hover:bg-amber-400 text-black font-black px-5 py-2.5 rounded-xl text-xs transition-all shadow-xs">
                            <span>Ir al Panel Principal</span>
                            <span>→</span>
                        </a>
                    @else
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 font-bold px-4 py-2.5 rounded-xl text-xs transition-all">
                            <span>Inicio</span>
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 bg-[#fbc101] hover:bg-amber-400 text-black font-black px-5 py-2.5 rounded-xl text-xs transition-all shadow-xs">
                            <span>Iniciar Sesión</span>
                            <span>→</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
