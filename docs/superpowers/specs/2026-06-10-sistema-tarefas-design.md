# Design: Sistema de Gerenciamento de Tarefas

**Data:** 2026-06-10  
**Status:** Aprovado em brainstorming  
**Stack:** PHP 8+ MVC simples + SQLite + JavaScript vanilla + Sortable.js

---

## 1. Visão geral

Sistema local para gerenciar projetos e tarefas via Kanban, rodando no XAMPP (localhost) sem autenticação. O usuário organiza **projetos** em colunas personalizáveis do Kanban e, dentro de cada card de projeto, gerencia uma **lista simples de tarefas** com arrastar para reordenar.

### Objetivos

- Criar e organizar projetos por prioridade/status em colunas Kanban personalizáveis
- Gerenciar tarefas dentro de cada projeto com criação rápida e conclusão em um clique
- Acompanhar progresso do projeto pelo percentual de tarefas concluídas
- Anexar arquivos a projetos e tarefas
- Arquivar projetos (recuperáveis) ou excluí-los permanentemente (com cascata)

### Fora de escopo

- Autenticação / multi-usuário
- Deploy em produção
- Notificações, comentários, histórico de alterações
- Framework PHP (Laravel, Slim, etc.)

---

## 2. Arquitetura

### Abordagem escolhida

**PHP com MVC simples + API JSON** — estrutura organizada sem framework pesado, com endpoints AJAX para drag-and-drop e CRUD em tempo real.

### Diagrama

```
┌─────────────────────────────────────────────────┐
│  Browser (HTML + CSS + JS)                      │
│  ├── Kanban principal (/)                       │
│  ├── Painel lateral (projetos)                  │
│  ├── Modal (tarefas)                            │
│  └── Página Arquivados (/arquivados)            │
└──────────────────┬──────────────────────────────┘
                   │ fetch() JSON
┌──────────────────▼──────────────────────────────┐
│  PHP (Router → Controllers → Models)            │
│  ├── ColumnController                           │
│  ├── ProjectController                          │
│  ├── TaskController                             │
│  └── AttachmentController                       │
└──────────────────┬──────────────────────────────┘
                   │
        ┌──────────┴──────────┐
        │  SQLite (data/)     │  storage/uploads/
        └─────────────────────┘
```

### Estrutura de pastas

```
tarefas/
├── public/
│   ├── index.php          # Front controller + router
│   └── assets/
│       ├── css/app.css
│       └── js/
│           ├── app.js
│           ├── kanban.js
│           ├── panel.js
│           └── modal.js
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   └── Database.php       # PDO SQLite singleton
├── data/
│   └── tarefas.db         # Criado na primeira execução
├── storage/
│   ├── uploads/
│   │   ├── projects/
│   │   └── tasks/
│   └── logs/
├── docs/
└── migrations/
    └── 001_initial.sql
```

### Dependências externas (CDN)

- **Sortable.js** — drag-and-drop de colunas, projetos e tarefas
- **Inter** (Google Fonts) — tipografia

---

## 3. Modelo de dados

### Tabela `columns`

| Campo | Tipo | Observação |
|-------|------|------------|
| id | INTEGER PK AUTOINCREMENT | |
| name | TEXT NOT NULL | Nome da coluna |
| color | TEXT NOT NULL | Cor em hex (ex: `#3498DB`) |
| position | INTEGER NOT NULL DEFAULT 0 | Ordem horizontal no board |
| created_at | TEXT NOT NULL | ISO 8601 datetime |

### Tabela `projects`

| Campo | Tipo | Observação |
|-------|------|------------|
| id | INTEGER PK AUTOINCREMENT | |
| column_id | INTEGER NOT NULL FK → columns.id | Coluna atual |
| name | TEXT NOT NULL | Obrigatório |
| details | TEXT | Opcional, pode ser vazio |
| position | INTEGER NOT NULL DEFAULT 0 | Ordem dentro da coluna |
| archived_at | TEXT NULL | `NULL` = ativo; preenchido = arquivado |
| created_at | TEXT NOT NULL | ISO 8601 datetime |

### Tabela `tasks`

| Campo | Tipo | Observação |
|-------|------|------------|
| id | INTEGER PK AUTOINCREMENT | |
| project_id | INTEGER NOT NULL FK → projects.id ON DELETE CASCADE | |
| name | TEXT NOT NULL | Obrigatório |
| details | TEXT | Opcional |
| start_date | TEXT NULL | Data de início (YYYY-MM-DD) |
| completion_date | TEXT NULL | `NULL` = em aberto; preenchido = concluída |
| position | INTEGER NOT NULL DEFAULT 0 | Ordem na lista do card |
| created_at | TEXT NOT NULL | ISO 8601 datetime |

### Tabela `attachments`

| Campo | Tipo | Observação |
|-------|------|------------|
| id | INTEGER PK AUTOINCREMENT | |
| entity_type | TEXT NOT NULL | `'project'` ou `'task'` |
| entity_id | INTEGER NOT NULL | ID do projeto ou tarefa |
| original_name | TEXT NOT NULL | Nome original do arquivo |
| stored_name | TEXT NOT NULL | Nome único no disco |
| mime_type | TEXT NOT NULL | |
| file_size | INTEGER NOT NULL | Tamanho em bytes |
| created_at | TEXT NOT NULL | ISO 8601 datetime |

### Índices

- `projects(column_id, position)` — ordenação no Kanban
- `projects(archived_at)` — filtro de arquivados
- `tasks(project_id, position)` — ordenação no card
- `attachments(entity_type, entity_id)` — listagem de anexos

### Regras de negócio

| Regra | Comportamento |
|-------|---------------|
| Progresso | `COUNT(tasks WHERE completion_date IS NOT NULL) / COUNT(tasks) × 100` |
| Projeto sem tarefas | Progresso = 0% |
| Concluir tarefa | Botão ✓ define `completion_date` = data local de hoje |
| Reabrir tarefa | Limpar `completion_date` no modal |
| Arquivar projeto | Preenche `archived_at`; tarefas permanecem vinculadas |
| Restaurar projeto | Limpa `archived_at`; volta à coluna e posição originais |
| Excluir projeto | Remove projeto, tarefas (cascade) e todos os arquivos do disco |
| Excluir tarefa | Remoção permanente com confirmação; remove anexos do disco |
| Excluir coluna | Projetos movidos para a 1ª coluna (menor `position`); coluna removida |
| Miniatura do card | Primeiro anexo com `mime_type` iniciando em `image/` |
| Indicador 📎 | Existe ao menos um anexo no projeto |

### Paleta de cores predefinidas

`#E74C3C`, `#E67E22`, `#F1C40F`, `#2ECC71`, `#1ABC9C`, `#3498DB`, `#9B59B6`, `#34495E`, `#95A5A6`, `#FF6B9D`, `#6C5CE7`, `#00B894`

Mais seletor de cor personalizado (HTML5 color picker).

### Tipos de arquivo permitidos

| Extensões | Uso |
|-----------|-----|
| jpg, jpeg, png, gif, webp | Imagens (miniatura em projetos) |
| zip | Arquivo compactado |
| pdf | Documento PDF |
| txt | Texto |
| xls, xlsx | Planilha Excel |
| doc, docx | Documento Word |

Limite: **20 MB** por arquivo.

---

## 4. Interface

### 4.1 Kanban principal (`/`)

**Header:** título, botão `+ Coluna`, link `Arquivados`.

**Colunas (arrastáveis horizontalmente):**
- Cabeçalho colorido com nome da coluna
- Menu `⋯`: renomear, alterar cor, excluir
- Lista de cards de projeto
- Botão `+ Projeto` no rodapé

**Card de projeto (clique abre painel lateral):**
- Miniatura (primeira imagem) ou placeholder
- Nome do projeto
- Barra de progresso visual + texto `3/5`
- Ícone 📎 se houver anexos
- Lista de tarefas (arrastáveis para reordenar)
- Campo rápido `+ Nova tarefa...` — Enter cria tarefa só com nome
- Botão `+ Projeto` no rodapé da coluna

**Item de tarefa no card:**
- Ícone de arraste `⠿`
- Nome (clique abre modal)
- Botão ✓ concluir
- Estado concluído: texto riscado, opacidade reduzida

### 4.2 Painel lateral — Projeto

Desliza da direita. Usado para criar e editar.

Campos: nome, detalhes (textarea), lista de anexos com upload múltiplo.

Ações:
- **Salvar** — persiste alterações
- **Arquivar** — remove do Kanban
- **Excluir** — confirmação → remoção permanente com cascata

### 4.3 Modal — Tarefa

Campos: nome, data início, data conclusão, detalhes, anexos.

Ações:
- **Salvar**
- **Excluir** — confirmação → remoção permanente

### 4.4 Modal — Coluna

Campos: nome, paleta de 12 cores + color picker, preview da cor.

### 4.5 Página Arquivados (`/arquivados`)

Lista de projetos arquivados com: nome, data de arquivamento, progresso, contagem de tarefas.

Ações por projeto: **Restaurar** | **Excluir permanentemente**

Link: `← Voltar ao Kanban`

### 4.6 Estilo visual

- Fundo cinza claro (`#F4F5F7`)
- Cards brancos, sombra leve, bordas arredondadas (8px)
- Tipografia: Inter ou system-ui
- Scroll horizontal nas colunas em telas menores
- Toasts discretos para feedback de ações
- Interface em português

---

## 5. API REST JSON

Base: `/api/...`  
Formato de resposta:

```json
{ "success": true, "data": { } }
{ "success": false, "error": "Mensagem em português" }
```

### Colunas

| Método | Rota | Body | Ação |
|--------|------|------|------|
| GET | `/api/columns` | — | Listar colunas com projetos e tarefas ativos |
| POST | `/api/columns` | `{name, color}` | Criar coluna |
| PATCH | `/api/columns/{id}` | `{name?, color?}` | Atualizar |
| PATCH | `/api/columns/reorder` | `{order: [id, ...]}` | Reordenar colunas |
| DELETE | `/api/columns/{id}` | — | Excluir (projetos → 1ª coluna) |

### Projetos

| Método | Rota | Body | Ação |
|--------|------|------|------|
| POST | `/api/projects` | `{column_id, name}` | Criar projeto |
| PATCH | `/api/projects/{id}` | `{name?, details?}` | Atualizar |
| PATCH | `/api/projects/move` | `{id, column_id, position}` | Mover/reordenar |
| PATCH | `/api/projects/{id}/archive` | — | Arquivar |
| PATCH | `/api/projects/{id}/restore` | — | Restaurar |
| DELETE | `/api/projects/{id}` | — | Excluir permanentemente |
| GET | `/api/projects/archived` | — | Listar arquivados |

### Tarefas

| Método | Rota | Body | Ação |
|--------|------|------|------|
| POST | `/api/tasks` | `{project_id, name}` | Criar tarefa |
| PATCH | `/api/tasks/{id}` | `{name?, details?, start_date?, completion_date?}` | Atualizar |
| PATCH | `/api/tasks/reorder` | `{project_id, order: [id, ...]}` | Reordenar no card |
| PATCH | `/api/tasks/{id}/complete` | — | Definir completion_date = hoje |
| DELETE | `/api/tasks/{id}` | — | Excluir permanentemente |

### Anexos

| Método | Rota | Body | Ação |
|--------|------|------|------|
| POST | `/api/attachments` | `multipart: entity_type, entity_id, file` | Upload |
| DELETE | `/api/attachments/{id}` | — | Excluir arquivo |
| GET | `/api/attachments/{id}/download` | — | Download |

### Carga inicial do Kanban

`GET /api/columns` retorna estrutura completa:

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Alta",
      "color": "#E74C3C",
      "position": 0,
      "projects": [
        {
          "id": 1,
          "name": "Meu Projeto",
          "details": "",
          "position": 0,
          "progress": 60,
          "task_count": 5,
          "completed_count": 3,
          "has_attachments": true,
          "thumbnail_url": "/api/attachments/1/download",
          "tasks": [
            {
              "id": 1,
              "name": "Tarefa 1",
              "position": 0,
              "completion_date": null,
              "is_completed": false
            }
          ]
        }
      ]
    }
  ]
}
```

---

## 6. Tratamento de erros

| Situação | HTTP | Mensagem |
|----------|------|----------|
| Nome vazio | 422 | "O nome é obrigatório." |
| Arquivo não permitido | 422 | "Tipo de arquivo não permitido." |
| Arquivo > 20 MB | 422 | "O arquivo excede o limite de 20 MB." |
| Entidade não encontrada | 404 | "Registro não encontrado." |
| Falha no upload | 500 | "Erro ao enviar arquivo." + rollback |
| Erro de banco | 500 | "Erro interno." + log em `storage/logs/` |
| Falha de rede (frontend) | — | Toast: "Erro de conexão. Tente novamente." |

Validação de upload: verificar extensão E MIME type. Nome no disco: `{uuid}_{sanitized_original}`.

---

## 7. Fluxos principais

### Criar tarefa rápida
1. Usuário digita nome no campo do card
2. Pressiona Enter
3. `POST /api/tasks` com `{project_id, name}`
4. Tarefa aparece no final da lista; progresso recalcula

### Concluir tarefa
1. Usuário clica ✓ no item da tarefa
2. `PATCH /api/tasks/{id}/complete`
3. `completion_date` = hoje; visual atualiza; progresso recalcula

### Mover projeto
1. Usuário arrasta card para outra coluna ou posição
2. `PATCH /api/projects/move` com nova `column_id` e `position`
3. Ordem persiste após reload

### Arquivar projeto
1. Painel lateral → Arquivar
2. `PATCH /api/projects/{id}/archive`
3. Card some do Kanban; aparece em `/arquivados`

### Excluir projeto
1. Painel lateral → Excluir → confirmação
2. `DELETE /api/projects/{id}`
3. Remove tarefas, anexos do banco e arquivos do disco

---

## 8. Plano de testes (verificação manual)

| # | Cenário | Resultado esperado |
|---|---------|-------------------|
| 1 | Criar coluna com cor personalizada | Coluna aparece no board com a cor |
| 2 | Criar projeto + tarefa rápida (Enter) | Tarefa no card; progresso 0% |
| 3 | Concluir tarefa pelo botão ✓ | Data preenchida; visual riscado; % atualiza |
| 4 | Arrastar projeto entre colunas | Posição persiste após reload |
| 5 | Arrastar tarefas dentro do card | Ordem persiste após reload |
| 6 | Arrastar colunas | Ordem persiste após reload |
| 7 | Upload imagem no projeto | Miniatura aparece no card |
| 8 | Upload pdf/zip no projeto | Ícone 📎 aparece |
| 9 | Anexar arquivo em tarefa (modal) | Arquivo listado no modal |
| 10 | Arquivar projeto | Some do Kanban; aparece em Arquivados |
| 11 | Restaurar projeto | Volta ao Kanban na coluna original |
| 12 | Excluir projeto | Remove tarefas e arquivos do disco |
| 13 | Excluir tarefa no modal | Some do card; % recalcula |
| 14 | Excluir coluna com projetos | Projetos movidos para 1ª coluna |
| 15 | Editar tarefa no modal (datas, detalhes) | Alterações persistem |

---

## 9. Decisões consolidadas

| Tópico | Decisão |
|--------|---------|
| Stack | PHP 8+ MVC simples + SQLite + JS vanilla + Sortable.js |
| Autenticação | Nenhuma (localhost) |
| Kanban | Apenas de projetos; colunas personalizáveis com cores |
| Tarefas | Lista simples dentro do card; sem colunas próprias |
| Criar tarefa | Campo rápido + Enter no card |
| Editar tarefa | Modal |
| Concluir tarefa | Botão ✓ → data automática (hoje) |
| Criar/editar projeto | Painel lateral |
| Card do projeto | Nome + progresso + miniatura + contador + 📎 |
| Arquivar | Página separada `/arquivados` com restaurar |
| Excluir projeto | Permanente + cascata (tarefas + arquivos) |
| Excluir tarefa | Permanente com confirmação |
| Idioma | Português |
