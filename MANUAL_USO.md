# 📖 Manual de Uso: MicroServices Hub

Este documento é um guia passo a passo de como interagir com o sistema e entender o fluxo dos dados por baixo dos panos (Comunicação Síncrona HTTP e Assíncrona via RabbitMQ).

---

## 🧭 1. Entendendo o Dashboard Principal
Acesse o Dashboard: **[http://localhost:8003](http://localhost:8003)**

A tela inicial ("Visão Geral") mostrará as métricas totais do ecossistema. Inicialmente estará tudo zerado. 
Ela consolida informações lendo do banco de dados local do Dashboard, que é populado **automaticamente** pelas filas do RabbitMQ.

---

## 👤 2. Cadastrando um Usuário (Fluxo Síncrono -> Assíncrono)
Para o sistema ter utilidade, precisamos de usuários.

1. No menu lateral, clique em **Usuários**.
2. Clique no botão azul **Novo Usuário**.
3. Preencha o formulário (ex: Nome: `Lucas`, Email: `lucas@email.com`) e salve.

### O que acontece nos bastidores?
1. O seu clique de salvar no Dashboard faz uma **Requisição HTTP POST (Síncrona)** para o `Users Service` (porta 8001).
2. O `Users Service` valida, salva no seu próprio banco de dados e **publica um evento** `user.created` no RabbitMQ.
3. O `Users Service` responde "OK" para o Dashboard, que exibe a mensagem verde de sucesso.
4. Ao mesmo tempo (em milissegundos), o container `dashboard-worker` lê o evento `user.created` do RabbitMQ e **salva os dados do usuário no Cache Local** do Dashboard.

---

## 📦 3. Criando um Pedido (Múltiplos Consumers)
Com o usuário criado, observe o ID dele na tabela (ex: `1`). Vamos atrelar um pedido a ele.

1. No menu lateral, vá em **Pedidos**.
2. Clique em **Novo Pedido**.
3. Preencha com o **ID do Usuário** (`1`), Produto (`Macbook Pro`) e Valor (`15000.00`).
4. Clique em Salvar.

### O que acontece nos bastidores?
1. O Dashboard faz um POST HTTP Síncrono para o `Orders Service` (porta 8002).
2. O `Orders Service` salva o pedido e publica o evento `order.created` no RabbitMQ.
3. Imediatamente, o `dashboard-worker` ouve o evento `order.created` e **atualiza o Dashboard com os dados do pedido**.

---

## 🕵️ 4. Investigando o Log de Eventos e Observabilidade
Como sabemos que a mensageria funcionou e não perdemos dados?

1. No menu lateral, clique em **Log de Eventos**.
2. Você verá uma tabela contendo **cada mensagem JSON** que trafegou pelo RabbitMQ.
3. Isso demonstra o padrão de rastreabilidade (Event Sourcing). Se um dia o Dashboard for apagado, poderíamos reconstituir toda a base de dados apenas relendo esses eventos antigos da fila.

---

## 🛑 5. Testando a Resiliência (Simulando uma Queda)
O grande benefício dessa arquitetura é a **Resiliência e Tolerância a Falhas**. Vamos testar:

1. Abra seu terminal e derrube "acidentalmente" o microserviço de Usuários:
```bash
docker compose stop users-service
```
2. Acesse o Dashboard em **[http://localhost:8003/users](http://localhost:8003/users)**.
3. **Mágica:** A listagem de usuários continua funcionando e aparecendo! 
4. **Por quê?** O Dashboard vai tentar consultar o `Users Service` via HTTP. Como ele está fora do ar (timeout), o Dashboard faz um **Fallback automático para o Cache Local** (que foi populado silenciosamente pelo RabbitMQ).
5. A interface mostrará um Badge laranja escrito `Cache Local` ao lado dos usuários para indicar que a API oficial está offline, mas o sistema do Dashboard não saiu do ar!

Para religar:
```bash
docker compose start users-service
```

---

## 🐇 6. Gerenciamento Prático do RabbitMQ
Você tem acesso de administrador ao Message Broker para inspecionar os canais (exchanges) e filas (queues).

1. Acesse: **[http://localhost:15672](http://localhost:15672)**
2. Faça login com usuário **`guest`** e senha **`guest`**.
3. Vá na aba **Queues**. Você verá:
   - `dashboard.user_events`
   - `dashboard.order_events`
   - `orders.user_events`

Experimente criar um usuário ou pedido e veja, em tempo real, os gráficos do RabbitMQ saltando e indicando mensagens processadas (Message Rates).
