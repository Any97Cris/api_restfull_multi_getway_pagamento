# Payment Gateway API

Sistema gerenciador de pagamentos multi-gateway desenvolvido com **Laravel 11**, **MySQL**, **Nginx** e **Docker**.

## Nível Implementado

**Nível 2** — Valor da compra calculado via back-end com base nos produtos e quantidades. Gateways com autenticação.

---

## Requisitos

- [Docker](https://docs.docker.com/get-docker/) >= 24
- [Docker Compose](https://docs.docker.com/compose/install/) >= 2.0

---

## Instalação e Execução

### 1. Clone o repositório e acesse o diretório

```bash
git clone <url-do-repositório>
cd api_restful_multi_getway_pagamento
```

### 2. Configure as variáveis de ambiente

```bash
cp .env.example .env
```

> As variáveis já vêm pré-configuradas para o ambiente Docker. Ajuste se necessário.

### 3. Suba os containers

```bash
docker compose up -d --build
```

Isso irá subir:
- **app** — Aplicação Laravel (PHP 8.3-FPM) na porta 9000 internamente
- **nginx** — Servidor web disponível em `http://localhost:8000`
- **db** — MySQL 8.0 na porta `3306`
- **gateway_mock** — Mocks dos gateways nas portas `3001` e `3002`

### 4. Gere a chave da aplicação, rode as migrations e os seeders

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

### 5. Acesse a API

```
http://localhost:8000/api
```

---

## Usuários padrão (após seed)

| Role    | Email                    | Senha          |
|---------|--------------------------|----------------|
| admin   | admin@betalent.tech      | Admin@123      |
| manager | manager@betalent.tech    | Manager@123    |
| finance | finance@betalent.tech    | Finance@123    |
| user    | user@betalent.tech       | User@123456    |

---

## Executando os Testes

```bash
docker compose exec app php artisan test
```

Ou para rodar fora do Docker (requer PHP 8.2+ e Composer instalados):

```bash
composer install
php artisan test
```

---

## Roles e Permissões

| Role    | Gateways | Usuários | Produtos | Clientes | Transações | Reembolso |
|---------|----------|----------|----------|----------|------------|-----------|
| admin   | ✅       | ✅       | ✅       | ✅       | ✅         | ✅        |
| manager | ❌       | ✅       | ✅       | ✅       | ✅         | ❌        |
| finance | ❌       | ❌       | ✅       | ✅       | ✅         | ✅        |
| user    | ❌       | ❌       | ❌       | ✅       | ✅         | ❌        |

---

## Rotas da API

### Públicas

| Método | Rota         | Descrição                        |
|--------|--------------|----------------------------------|
| POST   | /api/login   | Autenticação — retorna um token  |
| POST   | /api/purchase | Realizar uma compra             |

#### Corpo do login

```json
{
  "email": "admin@betalent.tech",
  "password": "Admin@123"
}
```

#### Corpo da compra

```json
{
  "client": {
    "name": "João Silva",
    "email": "joao@example.com"
  },
  "card": {
    "number": "5569000000006063",
    "cvv": "010"
  },
  "products": [
    { "id": 1, "quantity": 2 },
    { "id": 2, "quantity": 1 }
  ]
}
```

### Privadas (requer `Authorization: Bearer {token}`)

#### Autenticação

| Método | Rota         | Descrição            |
|--------|--------------|----------------------|
| POST   | /api/logout  | Encerrar sessão      |

#### Gateways (somente admin)

| Método | Rota                                | Descrição                       |
|--------|-------------------------------------|---------------------------------|
| GET    | /api/gateways                       | Listar todos os gateways        |
| PATCH  | /api/gateways/{id}/toggle           | Ativar/desativar um gateway     |
| PATCH  | /api/gateways/{id}/priority         | Alterar prioridade do gateway   |

#### Corpo para atualizar prioridade

```json
{ "priority": 1 }
```

#### Usuários (admin e manager)

| Método | Rota              | Descrição              |
|--------|-------------------|------------------------|
| GET    | /api/users        | Listar usuários        |
| GET    | /api/users/{id}   | Detalhe do usuário     |
| POST   | /api/users        | Criar usuário          |
| PUT    | /api/users/{id}   | Atualizar usuário      |
| PATCH  | /api/users/{id}   | Atualizar parcialmente |
| DELETE | /api/users/{id}   | Deletar usuário        |

#### Corpo para criar usuário

```json
{
  "name": "Novo Usuário",
  "email": "novo@example.com",
  "password": "Senha@123",
  "role": "user"
}
```

Roles disponíveis: `admin`, `manager`, `finance`, `user`

#### Produtos (admin, manager e finance)

| Método | Rota                 | Descrição               |
|--------|----------------------|-------------------------|
| GET    | /api/products        | Listar produtos         |
| GET    | /api/products/{id}   | Detalhe do produto      |
| POST   | /api/products        | Criar produto           |
| PUT    | /api/products/{id}   | Atualizar produto       |
| PATCH  | /api/products/{id}   | Atualizar parcialmente  |
| DELETE | /api/products/{id}   | Deletar produto         |

> O campo `amount` é em **centavos** (ex: `9999` = R$ 99,99).

#### Corpo para criar produto

```json
{
  "name": "Plano Pro",
  "amount": 9999
}
```

#### Clientes (todos autenticados)

| Método | Rota                | Descrição                            |
|--------|---------------------|--------------------------------------|
| GET    | /api/clients        | Listar clientes                      |
| GET    | /api/clients/{id}   | Detalhe do cliente com suas compras  |

#### Transações (todos autenticados)

| Método | Rota                              | Descrição                         |
|--------|-----------------------------------|-----------------------------------|
| GET    | /api/transactions                 | Listar todas as transações        |
| GET    | /api/transactions/{id}            | Detalhe de uma transação          |
| POST   | /api/transactions/{id}/refund     | Realizar reembolso (admin/finance) |

---

## Arquitetura Multi-Gateway

O sistema tenta processar a cobrança sequencialmente pelos gateways ativos, em ordem de prioridade (menor número = maior prioridade):

1. Tenta o **Gateway 1** (prioridade 1)
2. Se falhar, tenta o **Gateway 2** (prioridade 2)
3. Se todos falharem, retorna erro 422

A lógica é implementada no `GatewayManager` que utiliza o padrão **Strategy** via a interface `GatewayInterface`.

Para adicionar um novo gateway:
1. Crie um service em `app/Services/Gateways/GatewayXService.php` implementando `GatewayInterface`
2. Registre o driver no array `$drivers` do `GatewayManager`
3. Adicione o seed do gateway na tabela `gateways`

---

## Estrutura do Projeto

```
app/
├── Contracts/
│   └── GatewayInterface.php      # Interface para gateways
├── DTOs/
│   ├── PaymentData.php           # Dados de pagamento
│   └── PaymentResult.php         # Resultado do pagamento
├── Http/
│   ├── Controllers/              # Controllers da API
│   ├── Middleware/
│   │   └── RoleMiddleware.php    # Controle de acesso por role
│   └── Requests/                 # Form Requests com validação
├── Models/                       # Models Eloquent
├── Providers/
│   └── AppServiceProvider.php
└── Services/
    ├── GatewayManager.php        # Orquestrador de gateways
    └── Gateways/
        ├── Gateway1Service.php   # Integração Gateway 1
        └── Gateway2Service.php   # Integração Gateway 2
database/
├── factories/                    # Factories para testes
├── migrations/                   # Migrations do banco
└── seeders/                      # Seeders iniciais
docker/
├── nginx/
│   └── default.conf              # Configuração Nginx
└── php/
    └── php.ini                   # Configuração PHP
tests/
├── Feature/                      # Testes de feature (integração)
└── Unit/                         # Testes unitários
```

---

## Variáveis de Ambiente Relevantes

| Variável             | Descrição                        | Padrão                |
|----------------------|----------------------------------|-----------------------|
| `DB_HOST`            | Host do MySQL                    | `db`                  |
| `DB_DATABASE`        | Nome do banco                    | `payment_gateway`     |
| `DB_USERNAME`        | Usuário do banco                 | `payment_user`        |
| `DB_PASSWORD`        | Senha do banco                   | `payment_password`    |
| `GATEWAY1_URL`       | URL do Gateway 1                 | `http://gateway_mock:3001` |
| `GATEWAY1_EMAIL`     | Email de autenticação Gateway 1  | `dev@betalent.tech`   |
| `GATEWAY1_TOKEN`     | Token de autenticação Gateway 1  | —                     |
| `GATEWAY2_URL`       | URL do Gateway 2                 | `http://gateway_mock:3002` |
| `GATEWAY2_AUTH_TOKEN`| Token de autenticação Gateway 2  | —                     |
| `GATEWAY2_AUTH_SECRET`| Secret de autenticação Gateway 2| —                     |

---

## Comandos úteis

```bash
# Ver logs da aplicação
docker compose logs -f app

# Acessar o container da aplicação
docker compose exec app bash

# Rodar migrations e seeders do zero
docker compose exec app php artisan migrate:fresh --seed

# Rodar testes
docker compose exec app php artisan test

# Parar todos os containers
docker compose down

# Parar e remover volumes (dados do banco)
docker compose down -v
```
