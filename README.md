# 💰 Sistema Financeiro Familiar

Um gerenciador financeiro completo, moderno e inteligente. Desenvolvido para facilitar o controle de gastos pessoais e familiares através de uma interface intuitiva, responsiva e rica em recursos analíticos.

## ✨ Principais Funcionalidades

- **Perfis Dinâmicos (Estilo Netflix):** Alterne rapidamente entre o seu perfil "Pessoal" e o perfil da sua "Família". Convide membros, compartilhe orçamentos e veja o saldo consolidado da casa.
- **Gestão de Cartões de Crédito:** Controle múltiplos cartões, limites, datas de fechamento e vencimento.
- **Compras Parceladas:** Ao lançar uma compra parcelada, o sistema automaticamente projeta e insere as faturas nos meses correspondentes.
- **Auto-categorização Inteligente:** Motor que aprende com o seu histórico de lançamentos e categoriza automaticamente novas despesas.
- **Orçamentos e Metas (Goals):** Defina limites de gastos por categoria e acompanhe o progresso de metas de economia (ex: "Viagem Disney") com cálculo automático de meses restantes.
- **Push Notifications:** Receba alertas no navegador caso uma despesa atinja 90% do orçamento estipulado para a categoria.
- **Importação/Exportação CSV:** Exporte seus relatórios ou importe extratos bancários com um sistema robusto que previne travamentos (Rate Limiting e chunking).
- **Dark Mode e Light Mode:** Interface que se adapta à sua preferência com um design unificado e elegante.
- **PWA (Progressive Web App):** Instale o sistema diretamente na tela inicial do seu celular (Android/iOS) como um aplicativo nativo.

## 🛠️ Stack Tecnológica

- **Backend:** Laravel 11 (PHP 8.2+)
- **Frontend:** Vue.js 3 (Composition API) + Inertia.js
- **Estilização:** Tailwind CSS + PrimeVue 4
- **Banco de Dados:** MariaDB / MySQL
- **Gráficos:** Chart.js

## 🚀 Instalação (Ambiente de Desenvolvimento)

1. Clone o repositório:
```bash
git clone https://github.com/seu-usuario/SistemaFinanceiro.git
cd SistemaFinanceiro
```

2. Instale as dependências do PHP e Node:
```bash
composer install
npm install
```

3. Configure o ambiente:
```bash
cp .env.example .env
php artisan key:generate
```

4. Configure o banco de dados no arquivo `.env` e rode as migrations:
```bash
php artisan migrate
```

5. Compile os assets e inicie o servidor:
```bash
npm run dev
php artisan serve
```

## 🌐 Deploy em Produção (cPanel / Hospedagem Compartilhada)

Este sistema foi blindado e otimizado para rodar perfeitamente em ambientes como cPanel, AlmaLinux e PM2.

1. Faça o upload dos arquivos para a sua hospedagem (ex: dentro de `public_html` ou na raiz do domínio).
2. Configure seu arquivo `.env` para produção:
```env
APP_ENV=production
APP_DEBUG=false
# Insira os dados do banco de dados de produção
```
3. Acesse no navegador o utilitário de instalação:
`https://seusite.com/cpanel-setup.php`
*(Este script rodará as migrations, criará o storage link e limpará os caches do Laravel automaticamente).*

4. **⚠️ IMPORTANTE:** Após a execução bem-sucedida, acesse o gerenciador de arquivos do cPanel e **exclua o arquivo `cpanel-setup.php`** da pasta `public` por questões de segurança.

## 🔒 Segurança e Performance Implementadas
- **Database Indexes:** Otimizado para buscas rápidas mesmo com centenas de milhares de lançamentos.
- **Rate Limiting:** Proteção Anti-Bot e Anti-Spam nas rotas de Login, Registro, Convites de Família e Importação de CSV.
- **Forçar SSL:** O Laravel está configurado para forçar o carregamento de assets via `https://` em ambiente de produção.
- **Tratamento de Arquivos:** Uploads de CSV limitados em tamanho e processados em lotes.

---
Desenvolvido com 🩵 e foco em UI/UX.
