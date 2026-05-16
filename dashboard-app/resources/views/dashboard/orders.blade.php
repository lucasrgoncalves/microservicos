@extends('layouts.app')

@section('page-title', 'Pedidos')

@section('content')
<div class="flex justify-between items-center mb-6">
    <p class="page-subtitle mb-0">Listagem global de pedidos do <strong>Orders Service</strong></p>
    <button class="btn btn-primary" onclick="document.getElementById('modalCreateOrder').classList.add('active')">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Novo Pedido
    </button>
</div>

<div class="card">
    <div class="table-wrapper">
        @if(empty($orders))
            <div class="empty-state">
                <p>Nenhum pedido encontrado. Crie um novo para testar a comunicação.</p>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>ID Pedido</th>
                        <th>User ID</th>
                        <th>Produto</th>
                        <th>Valor</th>
                        <th>Status</th>
                        <th>Origem</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td class="text-muted">#{{ $order['id'] }}</td>
                            <td class="text-muted">User {{ $order['user_id'] }}</td>
                            <td style="font-weight:500;">{{ $order['product'] }}</td>
                            <td style="color:var(--accent-green); font-weight:600;">R$ {{ number_format($order['price'], 2, ',', '.') }}</td>
                            <td>
                                <span class="badge badge-purple">{{ $order['status'] }}</span>
                            </td>
                            <td>
                                @if(isset($order['_cached']) && $order['_cached'])
                                    <span class="badge badge-amber" title="Orders Service indisponível, lendo do cache local">Cache Local</span>
                                @else
                                    <span class="badge badge-blue">Orders Service HTTP</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

{{-- Modal Novo Pedido --}}
<div class="modal-overlay" id="modalCreateOrder">
    <div class="modal">
        <h3>Criar Novo Pedido</h3>
        <p class="text-muted mb-4" style="line-height:1.5;">Esta ação fará uma requisição HTTP POST para o <strong>Orders Service</strong>.</p>
        
        <form action="{{ route('orders.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">ID do Usuário</label>
                <input type="number" name="user_id" class="form-input" required placeholder="Ex: 1">
            </div>
            <div class="form-group">
                <label class="form-label">Produto</label>
                <input type="text" name="product" class="form-input" required placeholder="Ex: Notebook Gamer">
            </div>
            <div class="form-group">
                <label class="form-label">Valor (R$)</label>
                <input type="number" step="0.01" name="price" class="form-input" required placeholder="Ex: 3500.00">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('modalCreateOrder').classList.remove('active')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Criar Pedido</button>
            </div>
        </form>
    </div>
</div>
@endsection
