@extends('public.layouts.app')

@section('title', $tournament ? ($tournament->name . ' — Live výsledky') : 'Turnaj v šipkách')

@push('styles')
<style>
    .bracket-scroll-wrapper {
        overflow-x: auto;
        overflow-y: visible !important;
        height: auto !important;
        max-height: none !important;
        padding-bottom: 25px;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
    }
    .bracket-container {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap !important;
        justify-content: flex-start;
        align-items: stretch;
        gap: 28px;
        width: max-content;
        min-width: 100%;
        margin: 0 auto;
        padding: 10px 15px;
        overflow-y: visible !important;
        height: auto !important;
        max-height: none !important;
    }
    .bracket-round {
        min-width: 260px;
        max-width: 290px;
        flex: 0 0 260px;
        display: flex;
        flex-direction: column;
        overflow-y: visible !important;
        height: auto !important;
    }
    .bracket-round-matches {
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        flex: 1;
        min-height: 100%;
        overflow-y: visible !important;
        height: auto !important;
    }
    .bracket-round-header {
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        margin-bottom: 14px;
        padding: 6px 12px;
        border-radius: 6px;
        text-align: center;
    }
    .header-winners {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .header-losers {
        background: #fff6e6;
        color: #e67e00;
        border: 1px solid #ffd899;
    }
    .header-gf {
        background: #e6f9f0;
        color: #009959;
        border: 1px solid #a3e9c6;
    }
    .match-card {
        background: #ffffff;
        border: 1px solid #e7ebf0;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 16px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        position: relative;
        transition: transform 0.15s, box-shadow 0.15s;
    }
    .match-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .match-card.completed {
        border-left: 4px solid #1bcfb4;
    }
    .match-card.scheduled,
    .match-card.pending {
        border-left: 4px solid #6c757d;
    }
    .match-card.in_progress {
        border-left: 4px solid #ffc107;
        box-shadow: 0 0 10px rgba(255, 193, 7, 0.25);
        background: #fffdf5;
    }
    .player-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 8px;
        border-radius: 6px;
        margin-bottom: 2px;
        min-width: 0;
    }
    .player-row.winner {
        background-color: #f0fdf4 !important;
        font-weight: bold;
        color: #15803d;
    }
    .player-row.loser {
        color: #6c757d;
        opacity: 0.85;
    }
    .score-badge {
        font-weight: 700;
        font-size: 1rem;
        min-width: 30px;
        text-align: center;
        padding: 2px 6px;
        border-radius: 4px;
    }
    .badge-gradient-primary {
        background: linear-gradient(to right, #C91A17, #A81512);
        color: #ffffff;
    }
    .badge-gradient-warning {
        background: linear-gradient(to right, #ffbf96, #fe7096);
        color: #ffffff;
    }
    .text-small {
        font-size: 0.8125rem;
    }
    .fs-7 {
        font-size: 0.75rem;
    }

    .public-bracket-tabs .nav-link {
        font-weight: 600;
        font-size: 0.875rem;
        color: #666666;
        border: 1px solid transparent;
        border-bottom: 2px solid transparent;
        padding: 10px 18px;
        border-radius: 8px 8px 0 0;
        transition: all 0.15s ease;
    }
    .public-bracket-tabs .nav-link:hover {
        color: var(--brand-red, #C91A17);
        border-color: #EAEAEA #EAEAEA transparent;
    }
    .public-bracket-tabs .nav-link.active {
        color: var(--brand-red, #C91A17) !important;
        background: #FFFFFF !important;
        border-color: #EAEAEA #EAEAEA #FFFFFF !important;
        border-bottom: 2px solid var(--brand-red, #C91A17) !important;
    }

    /* Zvýrazňující animace při živé aktualizaci zápasu */
    @keyframes matchCardPulse {
        0% {
            box-shadow: 0 0 0 0 rgba(201, 26, 23, 0.7);
            border-color: var(--brand-red, #c91a17) !important;
            transform: scale(1.02);
        }
        50% {
            box-shadow: 0 0 18px 3px rgba(201, 26, 23, 0.45);
            border-color: var(--brand-red, #c91a17) !important;
            transform: scale(1.025);
        }
        100% {
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
            transform: scale(1);
        }
    }

    .match-card-just-updated {
        animation: matchCardPulse 2.4s cubic-bezier(0.25, 1, 0.5, 1) !important;
        z-index: 10 !important;
        position: relative !important;
    }

    @media (max-width: 768px) {
        .bracket-scroll-wrapper {
            scroll-snap-type: x mandatory;
            padding-bottom: 30px;
        }
        .bracket-round {
            scroll-snap-align: start;
            min-width: 260px;
            max-width: 85vw;
            flex: 0 0 85vw;
        }
        .match-card {
            padding: 12px 14px;
        }
        .player-row {
            min-height: 40px;
            padding: 8px 10px;
        }
    }
</style>
@endpush

@section('content')
<div id="public-live-content" 
     data-tournament-id="{{ $tournament?->id }}" 
     data-version="{{ $liveVersion ?? '' }}" 
     data-live-endpoint="{{ $liveEndpoint ?? '' }}">
    @include('public.partials.tournament-content')
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('public-live-content');
    if (!container) return;

    let liveEndpoint = container.getAttribute('data-live-endpoint');
    let currentVersion = container.getAttribute('data-version') || '';
    let isRequestInFlight = false;
    let pollTimer = null;

    if (!liveEndpoint) return;

    function getActiveTabTarget() {
        const activeTabBtn = document.querySelector('#publicBracketTab .nav-link.active');
        return activeTabBtn ? activeTabBtn.getAttribute('data-bs-target') : null;
    }

    function restoreTab(tabTarget) {
        if (!tabTarget) return;
        const tabBtn = document.querySelector(`button[data-bs-target="${tabTarget}"]`);
        if (tabBtn) {
            if (window.bootstrap && window.bootstrap.Tab) {
                try {
                    window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                } catch (e) {
                    tabBtn.click();
                }
            } else {
                tabBtn.click();
            }
        }
    }

    function saveScrollPositions() {
        const scrollPositions = {
            window: { x: window.scrollX, y: window.scrollY },
            wrappers: {}
        };
        document.querySelectorAll('.bracket-scroll-wrapper').forEach((el, index) => {
            const key = el.getAttribute('data-scroll-key') || `idx_${index}`;
            scrollPositions.wrappers[key] = { left: el.scrollLeft, top: el.scrollTop };
        });
        return scrollPositions;
    }

    function restoreScrollPositions(positions) {
        if (!positions) return;
        document.querySelectorAll('.bracket-scroll-wrapper').forEach((el, index) => {
            const key = el.getAttribute('data-scroll-key') || `idx_${index}`;
            if (positions.wrappers && positions.wrappers[key]) {
                el.scrollLeft = positions.wrappers[key].left;
                el.scrollTop = positions.wrappers[key].top;
            }
        });
        if (positions.window) {
            window.scrollTo(positions.window.x, positions.window.y);
        }
    }

    function captureMatchSnapshots() {
        const snapshots = new Map();
        document.querySelectorAll('[id^="match-card-"]').forEach(card => {
            snapshots.set(card.id, card.innerHTML.trim());
        });
        return snapshots;
    }

    function highlightChangedMatches(previousSnapshots) {
        if (!previousSnapshots || previousSnapshots.size === 0) return;
        document.querySelectorAll('[id^="match-card-"]').forEach(card => {
            const prev = previousSnapshots.get(card.id);
            const current = card.innerHTML.trim();
            if (prev !== undefined && prev !== current) {
                card.classList.add('match-card-just-updated');
                setTimeout(() => {
                    card.classList.remove('match-card-just-updated');
                }, 2500);
            }
        });
    }

    async function checkLiveUpdate() {
        if (isRequestInFlight) return;
        isRequestInFlight = true;

        try {
            const separator = liveEndpoint.includes('?') ? '&' : '?';
            const url = `${liveEndpoint}${separator}version=${encodeURIComponent(currentVersion)}&_t=${Date.now()}`;

            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data && data.changed && typeof data.html === 'string') {
                // 1. Zaznamenáme stav před aplikací změn
                const activeTabTarget = getActiveTabTarget();
                const scrollState = saveScrollPositions();
                const previousMatches = captureMatchSnapshots();

                // 2. Provedeme update obsahu bez reloadu celé stránky
                container.innerHTML = data.html;

                if (data.version) {
                    currentVersion = data.version;
                    container.setAttribute('data-version', data.version);
                }
                if (data.tournament_id) {
                    container.setAttribute('data-tournament-id', data.tournament_id);
                }

                // 3. Obnovíme záložku a pozice scrollu
                restoreTab(activeTabTarget);
                restoreScrollPositions(scrollState);

                // 4. Zvýrazníme aktualizované karty
                highlightChangedMatches(previousMatches);
            }
        } catch (err) {
            // Tiché zotavení při dočasném výpadku spojení
        } finally {
            isRequestInFlight = false;
            scheduleNextPoll();
        }
    }

    function scheduleNextPoll() {
        if (pollTimer) clearTimeout(pollTimer);
        const interval = document.hidden ? 10000 : 2000;
        pollTimer = setTimeout(checkLiveUpdate, interval);
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkLiveUpdate();
        }
    });

    scheduleNextPoll();
});
</script>
@endpush
