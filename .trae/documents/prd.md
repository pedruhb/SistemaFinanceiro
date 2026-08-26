## 1. Visão Geral do Produto
Sistema financeiro familiar robusto, responsivo e estável, construído com Laravel, PrimeVue, InertiaJS e TailwindCSS. Permite que os usuários registrem movimentações financeiras, criem famílias e adicionem membros. O sistema oferece uma visão clara da saúde financeira tanto pessoal quanto da família, incluindo categorização automática de gastos, gráficos interativos e acesso personalizado via links familiares exclusivos.

## 2. Funcionalidades Principais

### 2.1 Papéis de Usuário
| Papel | Método de Registro | Permissões Principais |
|------|---------------------|------------------|
| Administrador da Família | Cria a família no registro ou dashboard | Gerenciar configurações da família, convidar membros, ver visão global e pessoal |
| Membro da Família | Via código da família no login ou link exclusivo | Registrar transações, ver painel pessoal e painel geral da família |
| Usuário Normal | Registro padrão (sem código) | Funcionalidades de finanças pessoais e permissão para criar uma nova família |

### 2.2 Módulos de Funcionalidade
1. **Autenticação**: Registro padrão, Login com suporte a código da família (atribuição automática), Login personalizado via link (ex: `/{slug}`).
2. **Dashboard de Saúde Financeira**: Resumo de receitas/despesas, saldo atual, gráficos de evolução e categorização automática.
3. **Gestão Familiar**: Criação de família, geração de código de convite, gerenciamento de membros da família.
4. **Lançamentos Financeiros**: Entradas e saídas categorizadas (Renda Fixa, Gasto Fixo, Renda Extra, Gasto Extra).

### 2.3 Detalhes da Página
| Nome da Página | Nome do Módulo | Descrição da Funcionalidade |
|-----------|-------------|---------------------|
| Login & Registro | Autenticação | Formulários de entrada; campo opcional para "Código da Família" no login padrão. |
| Login Familiar | Autenticação | Interface acessada via slug (`/{slug}`); foca no contexto da família específica. |
| Dashboard Pessoal | Visão Pessoal | Gráficos (Chart.js via PrimeVue) da saúde financeira do usuário logado. |
| Dashboard Familiar | Visão Global | Visão consolidada da saúde financeira da família, comparativos e categorias automáticas. |
| Transações | Lançamentos | Interface rica (Tabelas PrimeVue) para listar, criar, editar e excluir movimentações. |
| Configurações | Gestão Familiar | Página para o administrador gerar links de convite, alterar o slug e gerenciar membros. |

## 3. Fluxo Principal
O usuário entra na plataforma, escolhendo acessar sua conta pessoal ou familiar. Ele pode realizar lançamentos, que alimentam automaticamente os painéis visuais com gráficos interativos.

```mermaid
flowchart TD
    A["Acesso (/{slug} ou /login)"] --> B{"Possui Código Familiar?"}
    B -- "Sim" --> C["Atribui à Família"]
    B -- "Não" --> D["Conta Normal"]
    C --> E["Dashboard (Pessoal e Familiar)"]
    D --> E
    E --> F["Lançamentos Financeiros"]
    F --> G["Cálculo de Saúde Financeira e Categorização"]
    G --> E
    E --> H["Gestão da Família (Admin)"]
```

## 4. Design da Interface do Usuário

### 4.1 Estilo de Design
- **Paleta de Cores**: Minimalista e moderna (Branco/Cinza para fundos, Esmeralda para receitas, Rose para despesas, Indigo/Slate para elementos primários).
- **Estilo de Botão**: Bordas levemente arredondadas, efeitos de hover sutis (TailwindCSS + PrimeVue).
- **Tipografia**: Sans-serif limpa e moderna (Inter ou Roboto) focada em alta densidade de informação e legibilidade de números.
- **Layout**: Painel administrativo com Sidebar responsiva (menu de navegação lateral) e área de conteúdo baseada em Cards.
- **Ícones**: PrimeIcons ou integração com Lucide Icons para um visual sofisticado.

### 4.2 Visão Geral do Design da Página
| Nome da Página | Nome do Módulo | Elementos de UI |
|-----------|-------------|-------------|
| Dashboard | Indicadores & Gráficos | Cards numéricos grandes, Gráficos de rosca (despesas) e linhas (evolução), Tabelas resumidas. |
| Lançamentos | Tabela de Dados | DataTables avançados (ordenação, filtros, paginação rápida), modais flutuantes para novos registros. |

### 4.3 Responsividade
- Focado em **Desktop-first** (para lidar com tabelas complexas e densidade de informações financeiras), com degradação suave e adaptação fluida (Mobile-adaptive) usando Tailwind. Componentes de toque otimizados no mobile.
