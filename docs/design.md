# Guia de design

Visual amigável, inspirado em produtos comerciais: dashboards SaaS (Linear, Stripe, Vercel) no painel e
páginas de splash de Wi-Fi para visitantes no portal. Cantos arredondados, sombras suaves, bastante espaço
e um azul vivo como única cor de ação. Tokens em `public/assets/admin.css` e `public/assets/portal.css`.

## Temas

| Área | Temas | Como escolhe |
|---|---|---|
| Painel | claro e escuro | o administrador escolhe Claro, Escuro ou Sistema (cookie `cp_tema`); prioridade: escolha do usuário → sistema → claro. O servidor já entrega o tema no HTML, sem piscar |
| Portal do visitante | **somente claro** | `color-scheme: light`, sem variação pelo sistema (controles nativos também ficam claros) |

## Cores

| Token | Claro | Escuro | Uso |
|---|---|---|---|
| `--acao` | `#2563EB` | `#2563EB` (texto `#8AB4FF`) | botões principais, links, item ativo, foco. Hover `#1D4ED8` |
| `--acao-suave` | `#EFF4FF` | `#1E2A4A` | botão secundário, item ativo do menu |
| `--fundo` | `#F5F7FB` | `#0F141C` | fundo da aplicação (nunca preto puro) |
| `--superficie` | `#FFFFFF` | `#161D27` | cartões, tabelas, formulários |
| `--superficie-2` | `#F8FAFC` | `#1C2532` | cabeçalho de tabela, hover, campos desabilitados |
| `--texto` | `#0F172A` | `#E6EAF0` | texto principal |
| `--texto-2` | `#475569` | `#A4AFBF` | texto secundário |
| `--texto-3` | `#64748B` | `#8592A5` | dicas, rótulos pequenos (contraste mínimo 4,5:1) |
| `--borda` | `#E2E8F0` | `#283243` | divisórias e bordas de campos |

Estados (fundo suave + texto escuro do mesmo tom; no escuro, fundo escuro + texto claro e menos saturado):
sucesso verde `#ECFDF3`/`#067647`, aviso âmbar `#FFFAEB`/`#B54708`, erro vermelho `#FEF3F2`/`#B42318`,
informação azul `#EFF8FF`/`#175CD3`. Cor só onde significa algo: ação ou estado.

Cor do site no portal: cada site pode trocar a cor de ação, desde que o texto branco tenha contraste ≥ 4,5:1.

## Tipografia

- **Inter** (pilha com fonte do sistema), 400/500/600/700. Corpo 14px no painel, 16px no portal.
- Títulos: 24px/700 (página), 18px/600 (seção), 15px/600 (cartão).
- Monoespaçada só para identificadores (MAC, ID UniFi, CPF, data/hora em tabela).
- Só a primeira letra maiúscula em títulos, botões e menus.

## Forma e espaço

- Base de 4px; espaçamentos 8, 12, 16, 20, 24, 32.
- Cantos: 8px em campos e botões, 12px em cartões, 16px no cartão do portal, pills totalmente arredondadas.
- Sombras suaves e neutras no tema claro (`0 1px 2px` + `0 4px 12px` com 6% de opacidade). No escuro, a elevação vem da superfície mais clara.
- Controles com 38px de altura no painel e 48px no portal; alvos de toque de pelo menos 44px.
- Foco sempre visível: anel azul de 3px com transparência.

## Componentes

- **Barra lateral** (painel): 240px, ícones de 18px com rótulo, item ativo em fundo azul suave; no celular vira barra superior com rolagem.
- **Botões**: principal (azul sólido), secundário (azul suave), confirmação (verde suave), perigo (vermelho suave), fantasma (sem fundo).
- **Cartões**: superfície branca, canto 12px, sombra suave; cabeçalho com título de 15px.
- **Indicadores** (início): cartão com ícone em círculo de cor suave, número grande e rótulo.
- **Tabelas**: dentro de cartão, cabeçalho em `--superficie-2`, linhas com hover suave.
- **Pills de estado**: arredondadas, texto 12px/600 sobre fundo suave do estado.
- **Ícones**: traço de 2px (estilo Lucide), SVG inline em `currentColor`, definidos em `src/helpers.php` (`icone()`).

## Portal do visitante

- Cartão central de até 420px sobre fundo claro levemente azulado; no celular ocupa a tela toda.
- Logo do estabelecimento em destaque, título amigável e uma linha de boas-vindas.
- Campos de 48px com texto de 16px (sem zoom no iOS), botão largo de 48px.
- Confirmação com ícone de sucesso em círculo; erros com ícone de alerta e ação clara ("Tentar novamente").
- Funciona sem JavaScript (máscaras são só conforto).
