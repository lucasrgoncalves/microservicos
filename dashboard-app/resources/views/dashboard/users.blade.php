@extends('layouts.app')

@section('page-title', 'Usuários')

@section('content')
<div class="flex justify-between items-center mb-6">
    <p class="page-subtitle mb-0">Gerenciamento de usuários através do <strong>Users Service</strong></p>
    <button class="btn btn-primary" onclick="document.getElementById('modalCreateUser').classList.add('active')">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Novo Usuário
    </button>
</div>

<div class="card">
    <div class="table-wrapper">
        @if(empty($users))
            <div class="empty-state">
                <p>Nenhum usuário encontrado. Crie um novo para testar a comunicação entre serviços.</p>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Origem</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td class="text-muted">{{ $user['id'] }}</td>
                            <td style="font-weight:500;">{{ $user['name'] }}</td>
                            <td class="text-muted">{{ $user['email'] }}</td>
                            <td>
                                @if(isset($user['_cached']) && $user['_cached'])
                                    <span class="badge badge-amber" title="Users Service indisponível, lendo do cache local">Cache Local</span>
                                @else
                                    <span class="badge badge-blue">Users Service HTTP</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('user.orders', $user['id']) }}" class="btn btn-ghost" style="padding:4px 10px; font-size:11px;">
                                    Ver Pedidos
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

{{-- Modal Novo Usuário --}}
<div class="modal-overlay" id="modalCreateUser">
    <div class="modal">
        <h3>Criar Novo Usuário</h3>
        <p class="text-muted mb-4" style="line-height:1.5;">Esta ação fará uma requisição HTTP POST para o <strong>Users Service</strong>, que criará o registro e disparará um evento no RabbitMQ.</p>
        
        <form action="{{ route('users.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Nome Completo</label>
                <input type="text" name="name" class="form-input" required placeholder="Ex: Lucas Silva">
            </div>
            <div class="form-group">
                <label class="form-label">E-mail</label>
                <input type="email" name="email" class="form-input" required placeholder="Ex: lucas@email.com">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('modalCreateUser').classList.remove('active')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Criar Usuário</button>
            </div>
        </form>
    </div>
</div>
@endsection
