# Microservices Hub 🚀

Este projeto é um **estudo prático e completo de Arquitetura de Microserviços** orientada a eventos (Event-Driven Architecture), demonstrando a integração assíncrona e síncrona entre diferentes APIs. 

O objetivo principal é entender na prática a separação de responsabilidades, as diferenças de uso entre **HTTP (síncrono)** e **Filas/Mensageria (assíncrono)**, e os padrões de Cache Local (Event Carried State Transfer) para garantir resiliência quando serviços estiverem offline.

## 🏗️ Arquitetura e Serviços

O projeto foi dividido em três aplicações autônomas:

1. **👤 Users Service (Microserviço)**:
   - Responsável por gerenciar os dados dos usuários.
   - Ao criar um usuário, publica o evento `user.created` no RabbitMQ.
2. **📦 Orders Service (Microserviço)**:
   - Ouve o evento de usuários para se manter ciente dos clientes.
   - Responsável por criar e gerenciar pedidos.
   - Ao criar um pedido, publica o evento `order.created` no RabbitMQ.
3. **⚡ Dashboard App (Consumidora / API Gateway)**:
   - Possui uma interface rica (Blade) para monitorar todo o ecossistema.
   - Exibe a listagem de usuários e pedidos integrando-se via **HTTP REST** de forma síncrona aos outros serviços.
   - Ouve assincronamente todos os eventos do RabbitMQ e realiza um **Cache Local** no banco de dados. Se os microserviços originais caírem, o dashboard continua exibindo os dados salvos!
   - Conta com um log completo de eventos processados.

## 🛠 Tecnologias Utilizadas

- **PHP 8.4** & **Laravel 12**
- **RabbitMQ** (via biblioteca `php-amqplib`) para troca de mensagens e arquitetura Pub/Sub.
- **MySQL 8.0**
- **Docker & Docker Compose** (ambiente 100% conteinerizado)
- **Blade & CSS Vanilla** (Interface Premium responsiva baseada em Glassmorphism e Dark Mode)

---

## ⚙️ Como rodar o projeto localmente

O projeto possui toda a sua infraestrutura orquestrada via **Docker**. Você não precisa instalar PHP, MySQL ou RabbitMQ diretamente no seu computador.

### Pré-requisitos
- Docker e Docker Compose instalados.
- Nenhuma outra aplicação rodando nas portas `8001`, `8002`, `8003`, `3306` e `5672`.

### Passo a Passo

**1. Clone/Acesse o repositório e suba os containers**  
Na raiz do projeto (onde está o arquivo `docker-compose.yml`), execute o comando para construir e inicializar os serviços em background:
```bash
docker compose up -d --build
```
> *Nota: O primeiro build pode levar alguns minutos enquanto a imagem PHP Alpine é gerada e as dependências e extensões como `pdo_mysql` e `sockets` são instaladas.*

**2. Gere as chaves de criptografia das aplicações (Application Keys)**  
Como as aplicações são novas, é fundamental gerar as chaves do Laravel para todas elas:
```bash
docker compose exec users-service php artisan key:generate
docker compose exec orders-service php artisan key:generate
docker compose exec dashboard-app php artisan key:generate
```

**3. Execute as Migrations (Tabelas do Banco de Dados)**  
Os 3 bancos de dados foram criados automaticamente, mas agora precisamos criar as tabelas dentro de cada um deles rodando o Artisan de dentro dos containers:
```bash
docker compose exec users-service php artisan migrate --force
docker compose exec orders-service php artisan migrate --force
docker compose exec dashboard-app php artisan migrate --force
```
**4. Acesse e Teste!**  
A partir de agora, as APIs, os Workers de fila (ouvindo o RabbitMQ) e os bancos de dados estão 100% operacionais.
- **Dashboard Principal (Interface Visual):** [http://localhost:8003](http://localhost:8003)
- **Painel do RabbitMQ:** [http://localhost:15672](http://localhost:15672) (Usuário: `guest`, Senha: `guest`)

### 🧪 Fluxo para Teste:
1. Acesse o **Dashboard** e vá na aba **Usuários**.
2. Clique em "Novo Usuário" e cadastre alguém. Isso fará um POST HTTP Síncrono do Dashboard para o `users-service`.
3. O `users-service` vai salvar no banco dele e emitir um evento `user.created` no RabbitMQ.
4. O Worker do Dashboard vai ler o evento quase instantaneamente, gerar um Log de Evento e salvar o usuário no Cache Local.
5. Crie um **Pedido** na aba Pedidos com o ID do usuário gerado e veja o ciclo se repetir com o `orders-service`!
