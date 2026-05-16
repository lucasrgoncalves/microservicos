@extends('layouts.app')

@section('page-title', 'Pedidos do Usuário')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <div class="flex items-center gap-3">
            <a href="{{ route('users') }}" class="btn btn-ghost" style="padding:4px 8px; border-radius:4px;"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg></a>
            <h3 style="font-size:18px; margin:0;">
                @if($user)
                    {{ $user['name'] }} <span style="font-size:14px; font-weight:normal; color:var(--text-muted); ml-2">({{ $user['email'] }})</span>
                @else
                    Usuário Desconhecido (ID: {{ $userId }})
                @endif
            </h3>
        </div>
        <p class="page-subtitle mt-4 mb-0">Pedidos consultados via HTTP no Orders Service</p>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        @if(empty($orders))
            <div class="empty-state">
                <p>Nenhum pedido encontrado para este usuário.</p>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>ID Pedido</th>
                        <th>Produto</th>
                        <th>Valor</th>
                        <th>Status</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td class="text-muted">#{{ $order['id'] }}</td>
                            <td style="font-weight:500;">{{ $order['product'] }}</td>
                            <td style="color:var(--accent-green); font-weight:600;">R$ {{ number_format($order['price'], 2, ',', '.') }}</td>
                            <td><span class="badge badge-purple">{{ $order['status'] }}</span></td>
                            <td class="text-muted">{{ \Carbon\Carbon::parse($order['created_at'])->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
