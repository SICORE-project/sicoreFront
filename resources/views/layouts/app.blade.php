@extends('layouts.base')

{{--
  LAYOUT DES PAGES CONNECTÉES
  Inclut la sidebar, les messages serveur et la section "content".
  L'accès est protégé par sicore.auth dans routes/web.php.
--}}

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ filemtime(public_path('assets/css/app.css')) }}">
@endpush

@section('body_attributes')
class="app-body" @yield('page_attributes')
@endsection

@section('body')
  {{-- Menu construit depuis config/navigation.php. --}}
  <x-sidebar />
  @if (! ($hideFlashMessages ?? false))
    <x-flash-messages />
  @endif

  {{-- Chaque fichier resources/views/pages/... fournit cette section. --}}
  @yield('content')

  {{-- Alerte persistante : enseignants atteignant 60 ans (retraite) dans le périmètre. --}}
  <x-retirement-alert />

  @if (request()->routeIs('parametres.*', 'enseignants.*'))
    <x-delete-confirmation />
  @endif

  {{-- Calque utilisé par app.js pour fermer le menu sur mobile. --}}
  <div class="mobile-overlay" data-sidebar-close aria-hidden="true"></div>
@endsection
