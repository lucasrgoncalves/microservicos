@extends('layouts.app')

@section('page-title', 'Log de Eventos')

@section('content')
<div class="flex justify-between items-center mb-6">
    <p class="page-subtitle mb-0">Histórico de eventos consumidos via RabbitMQ pelo dashboard.</p>
    
    <form action="{{ route('events') }}" method="GET" class="flex gap-2">
        <select name="type" class="form-input" style="padding:6px 12px; font-size:12px; width:auto;" onchange="this.form.submit()">
            <option value="">Todos os Eventos</option>
            @foreach($allTypes as $type)
                <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ $type }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="card">
    <div class="table-wrapper">
        @if($events->isEmpty())
            <div class="empty-state">
                <p>Nenhum evento registrado ainda.</p>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Evento</th>
                        <th>Exchange / Origem</th>
                        <th>Payload Processado</th>
                        <th>Data/Hora</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $event)
                        <tr>
                            <td class="text-muted">{{ $event->id }}</td>
                            <td>
                                @if($event->event_type === 'user.created')
                                    <span class="badge badge-blue">{{ $event->event_type }}</span>
                                @elseif($event->event_type === 'order.created')
                                    <span class="badge badge-amber">{{ $event->event_type }}</span>
                                @else
                                    <span class="badge badge-purple">{{ $event->event_type }}</span>
                                @endif
                            </td>
                            <td><span class="badge badge-purple" style="opacity:0.8">{{ $event->source }}</span></td>
                            <td>
                                <code class="mono" style="color:var(--text-secondary); display:block; max-width:400px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ json_encode($event->payload) }}">
                                    {{ json_encode($event->payload) }}
                                </code>
                            </td>
                            <td class="text-muted">{{ $event->processed_at?->format('d/m/Y H:i:s') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

<div class="pagination">
    {{ $events->links('pagination::bootstrap-4') }}
</div>
@endsection
