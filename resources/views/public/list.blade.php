@extends('public.layouts.app')

@section('title', 'Veřejný přehled turnajů — Milevská liga')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold tracking-tight mb-1" style="font-size: 1.5rem; letter-spacing: -0.03em;">
            Veřejný přehled turnajů
        </h2>
        <p class="text-secondary mb-0" style="font-size: 0.875rem;">
            Kompletní archiv šipkových turnajů a live aréna
        </p>
    </div>

    <div class="d-flex align-items-center gap-2">
        <a href="{{ url('/') }}" class="vercel-btn-black" style="font-size: 0.8125rem;">
            <span class="live-dot me-1"></span>
            <span>Aktuální živý turnaj</span>
        </a>
        <a href="{{ route('public.leaderboard') }}" class="vercel-btn-outline" style="font-size: 0.8125rem;">
            <i class="mdi mdi-podium-gold me-1"></i> Žebříček
        </a>
    </div>
</div>

<div class="row g-3">
    @forelse($tournaments as $t)
        <div class="col-md-6 col-lg-4">
            <div class="vercel-card vercel-card-hover h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="vercel-badge {{ $t->status === 'ongoing' ? 'vercel-badge-live' : 'vercel-badge-finish' }}">
                            @if($t->status === 'ongoing')
                                <span class="live-dot"></span>
                            @endif
                            <span>{{ $t->status_label }}</span>
                        </span>
                        <span class="font-mono text-secondary" style="font-size: 0.75rem;">
                            {{ $t->date->format('d.m.Y') }}
                        </span>
                    </div>

                    <h4 class="fw-bold tracking-tight mb-2" style="font-size: 1.15rem; letter-spacing: -0.02em;">
                        <a href="{{ route('public.tournament.show', $t->id) }}" class="text-decoration-none text-dark">
                            {{ $t->name }}
                        </a>
                    </h4>

                    <div class="text-secondary mb-3" style="font-size: 0.8125rem;">
                        <div class="mb-1">&bull; Formát: {{ $t->format_label }}</div>
                        <div>&bull; Hráčů: {{ $t->players->count() }}</div>
                    </div>

                    @if($t->winner)
                        <div class="p-2 rounded mb-3 bg-light border d-flex align-items-center gap-2" style="font-size: 0.8125rem; border-left: 4px solid var(--brand-red, #c91a17) !important;">
                            <span>🏆</span>
                            <span class="text-truncate">Vítěz: <strong class="text-dark">{{ $t->winner->name }}</strong></span>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-top mt-2">
                    <a href="{{ route('public.tournament.show', $t->id) }}" class="vercel-btn-outline w-100 justify-content-center" style="font-size: 0.8125rem;">
                        <span>Zobrazit výsledky</span>
                        <span class="ms-1">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="vercel-card text-center py-5 text-secondary">
                <p class="mb-0">V systému zatím nejsou žádné turnaje.</p>
            </div>
        </div>
    @endforelse
</div>

@if($tournaments->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $tournaments->links() }}
    </div>
@endif
@endsection
