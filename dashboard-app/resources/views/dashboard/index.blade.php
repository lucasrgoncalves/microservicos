@extends('layouts.app')

@section('page-title', 'Dashboard')

@section('content')
<p class="page-subtitle">Visão geral do ecossistema de microserviços</p>

{{-- Stats Grid --}}
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-label">Total Usuários</div>
        <div class="stat-value">{{ $stats['total_users'] }}</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-label">Total Pedidos</div>
        <div class="stat-value">{{ $stats['total_orders'] }}</div>
    </div>
    <div class="stat-card green">
        <div class="stat-label">Eventos Processados</div>
        <div class="stat-value">{{ $stats['total_events'] }}</div>
    </div>
    <div class="stat-card amber">
        <div class="stat-label">Eventos user.created</div>
        <div class="stat-value">{{ $stats['user_events'] }}</div>
    </div>
    <div class="stat-card red">
        <div class="stat-label">Eventos order.created</div>
        <div class="stat-value">{{ $stats['order_events'] }}</div>
    </div>
</div>

{{-- Architecture Diagram --}}
<div class="card mb-6">
    <div class="card-header">
        <h3>🏗️ Arquitetura dos Microserviços</h3>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns: 1fr auto 1fr auto 1fr; gap:16px; align-items:center; font-size:13px;">
            <div style="background:rgba(79,142,247,0.1); border:1px solid rgba(79,142,247,0.3); border-radius:10px; padding:16px; text-align:center;">
                <div style="font-size:22px; margin-bottom:8px;">👤</div>
                <div style="font-weight:600; color:var(--accent-blue);">Users Service</div>
                <div style="color:var(--text-muted); font-size:11px; margin-top:4px;">:8001 · MySQL</div>
                <div style="margin-top:8px;">
                    <span class="badge badge-blue">Publisher</span>
                </div>
            </div>
            <div style="text-align:center; color:var(--text-muted);">
                <div style="font-size:10px; margin-bottom:4px;">HTTP</div>
                <div style="font-size:20px;">⇄</div>
            </div>
            <div style="background:rgba(139,92,246,0.1); border:1px solid rgba(139,92,246,0.3); border-radius:10px; padding:16px; text-align:center;">
                <div style="font-size:22px; margin-bottom:8px;">⚡</div>
                <div style="font-weight:600; color:var(--accent-purple);">Dashboard App</div>
                <div style="color:var(--text-muted); font-size:11px; margin-top:4px;">:8003 · MySQL</div>
                <div style="margin-top:8px;">
                    <span class="badge badge-purple">Consumer</span>
                </div>
            </div>
            <div style="text-align:center; color:var(--text-muted);">
                <div style="font-size:10px; margin-bottom:4px;">HTTP</div>
                <div style="font-size:20px;">⇄</div>
            </div>
            <div style="background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.3); border-radius:10px; padding:16px; text-align:center;">
                <div style="font-size:22px; margin-bottom:8px;">📦</div>
                <div style="font-weight:600; color:var(--accent-amber);">Orders Service</div>
                <div style="color:var(--text-muted); font-size:11px; margin-top:4px;">:8002 · MySQL</div>
                <div style="margin-top:8px;">
                    <span class="badge badge-amber">Pub/Sub</span>
                </div>
            </div>
        </div>
        <div style="text-align:center; margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
            <span style="font-size:11px; color:var(--text-muted);">🐇 RabbitMQ · Exchanges: <code style="background:rgba(255,255,255,0.07); padding:2px 6px; border-radius:4px;">users</code> &amp; <code style="background:rgba(255,255,255,0.07); padding:2px 6px; border-radius:4px;">orders</code></span>
        </div>
    </div>
</div>

{{-- Recent Events --}}
<div class="card">
    <div class="card-header">
        <h3>📡 Eventos Recentes</h3>
        <a href="{{ route('events') }}" class="btn btn-ghost" style="padding:6px 14px; font-size:12px;">Ver todos →</a>
    </div>
    <div class="table-wrapper">
        @if($recentEvents->isEmpty())
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                <p>Nenhum evento processado ainda.<br>Inicie o consumer: <code>php artisan rabbitmq:consume-all</code></p>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Evento</th>
                        <th>Origem</th>
                        <th>Payload</th>
                        <th>Processado em</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentEvents as $event)
                        <tr>
                            <td class="text-muted">{{ $event->id }}</td>
                            <td>
                                @if($event->event_type === 'user.created')
                                    <span class="badge badge-blue">{{ $event->event_type }}</span>
                                @else
                                    <span class="badge badge-amber">{{ $event->event_type }}</span>
                                @endif
                            </td>
                            <td><span class="badge badge-purple">{{ $event->source }}</span></td>
                            <td>
                                <code class="mono" style="color:var(--text-secondary);">
                                    {{ Str::limit(json_encode($event->payload), 60) }}
                                </code>
                            </td>
                            <td class="text-muted">{{ $event->processed_at?->format('d/m H:i:s') ?? '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
