## 1. Design da Arquitetura

A aplicação utiliza o ecossistema moderno do Laravel junto com Inertia.js para criar uma experiência de Single Page Application (SPA) clássica, combinada com a facilidade de desenvolvimento SSR/backend do Laravel.

```mermaid
graph TD
    Client["Navegador (Vue.js + PrimeVue + TailwindCSS)"] <-->|Inertia.js Protocol| Server["Laravel 11 (Controllers / Middleware)"]
    Server <-->|Eloquent ORM| DB[("MariaDB")]
```

## 2. Descrição Tecnológica
- **Frontend**: Vue.js 3 (Composition API), PrimeVue (Componentes UI), TailwindCSS (Estilização utilitária).
- **Conector**: InertiaJS (Roteamento e passagem de estado sem API REST).
- **Backend**: Laravel 11 (PHP 8.2+).
- **Banco de Dados**: MariaDB.
- **Autenticação**: Laravel Breeze ou Fortify (adaptado para Inertia).

## 3. Definições de Rota

| Rota | Propósito |
|-------|---------|
| `GET /` | Landing page ou redirecionamento para o dashboard |
| `GET /login` | Login geral |
| `POST /login` | Processamento do login (inclui validação do código familiar) |
| `GET /register` | Registro de usuário normal |
| `GET /{slug}` | Página de login com contexto familiar pré-carregado |
| `GET /dashboard` | Dashboard consolidado (saúde financeira) |
| `GET /transactions` | Listagem de transações (Rendas e Gastos) |
| `POST /transactions` | Registro de uma nova transação |
| `GET /family/settings` | Visualização/edição das configurações da família e membros |

## 4. Definições de API (Props do Inertia)
Em vez de endpoints de API REST puros, os dados são injetados nas views Vue através do Inertia. Exemplo de estrutura de dados enviada ao Dashboard:

```typescript
type FinancialData = {
  personal: {
    fixedIncome: number;
    fixedExpense: number;
    extraIncome: number;
    extraExpense: number;
    balance: number;
  };
  family?: {
    totalIncome: number;
    totalExpense: number;
    balance: number;
    categories: Array<{ name: string; amount: number }>;
  };
};
```

## 5. Diagrama da Arquitetura do Servidor

```mermaid
graph LR
    Router["Rotas (web.php)"] --> Middleware["Middleware (Auth, FamilyCheck)"]
    Middleware --> Controller["Controllers (Dashboard, Transaction)"]
    Controller --> Service["Services (FinancialCalcService, CategorizationService)"]
    Service --> Model["Eloquent Models"]
    Model --> Database[("MariaDB")]
```

## 6. Modelo de Dados

### 6.1 Definição do Modelo de Dados

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email
        string password
        bigint family_id FK "nullable"
    }
    FAMILIES {
        bigint id PK
        string name
        string slug "unique"
        string invite_code "unique"
        bigint created_by FK
    }
    TRANSACTIONS {
        bigint id PK
        bigint user_id FK
        bigint family_id FK "nullable"
        string type "fixed_income, fixed_expense, extra_income, extra_expense"
        decimal amount
        string description
        string category
        date transaction_date
    }
    
    FAMILIES ||--o{ USERS : "tem membros"
    USERS ||--o{ TRANSACTIONS : "cria"
    FAMILIES ||--o{ TRANSACTIONS : "agrega"
```

### 6.2 Linguagem de Definição de Dados (DDL Simplificado / Migrations)

- **Tabela families**: `id`, `name`, `slug` (unique), `invite_code` (unique), `created_by` (user_id).
- **Tabela users**: `id`, `name`, `email`, `password`, `family_id` (nullable).
- **Tabela transactions**: `id`, `user_id`, `family_id` (nullable), `type` (enum), `amount` (decimal), `description`, `category` (string, atribuição auto/manual), `transaction_date` (date).
