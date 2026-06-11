# Gerenciador de Tarefas

Sistema local para gerenciar projetos e tarefas via Kanban, desenvolvido para rodar no [XAMPP](https://www.apachefriends.org/) (localhost). Organize projetos em colunas personalizáveis, acompanhe o progresso das tarefas e anexe arquivos — tudo em português, sem necessidade de autenticação.

**Repositório:** [github.com/alian87/tarefas](https://github.com/alian87/tarefas)

---

## Funcionalidades

- **Kanban de projetos** — colunas personalizáveis com cores, arrastar e soltar (Sortable.js)
- **Tarefas por projeto** — criação rápida com Enter, conclusão em um clique, reordenação no card
- **Progresso visual** — barra e contador `concluídas/total` em cada card
- **Anexos** — upload em projetos e tarefas (imagens, PDF, ZIP, Office, etc.)
- **Miniaturas** — primeira imagem anexada aparece no card do projeto
- **Arquivamento** — projetos arquivados com opção de restaurar ou excluir permanentemente
- **Tarefas padrão** — grupos reutilizáveis de tarefas para aplicar em novos projetos
- **Gestão de colunas** — página dedicada para criar, editar e reordenar colunas

---

## Stack

| Camada | Tecnologia |
|--------|------------|
| Backend | PHP 8+ (MVC simples, sem framework) |
| Banco | SQLite (`data/tarefas.db`) |
| Frontend | HTML, CSS, JavaScript vanilla |
| Drag & drop | [Sortable.js](https://sortablejs.github.io/Sortable/) (CDN) |
| Tipografia | [Inter](https://fonts.google.com/specimen/Inter) (Google Fonts) |

---

## Requisitos

- [XAMPP](https://www.apachefriends.org/) com PHP 8.0 ou superior
- Módulo `mod_rewrite` do Apache habilitado
- Extensão PHP `pdo_sqlite` habilitada

---

## Instalação

1. Clone o repositório na pasta `htdocs` do XAMPP:

```bash
git clone https://github.com/alian87/tarefas.git
cd tarefas
```

2. Inicie o Apache no painel do XAMPP.

3. Acesse no navegador:

```
http://localhost/tarefas/
```

4. Na primeira execução, o banco SQLite é criado automaticamente em `data/tarefas.db` a partir das migrations em `migrations/`.

---

## Estrutura do projeto

```
tarefas/
├── index.php              # Front controller
├── .htaccess              # Rewrite para assets e rotas
├── app/
│   ├── bootstrap.php      # Autoload e inicialização
│   ├── config.php         # Constantes e configurações
│   ├── Database.php       # PDO SQLite (singleton)
│   ├── Router.php         # Rotas web e API
│   ├── Controllers/       # Lógica HTTP
│   ├── Models/            # Acesso ao banco
│   └── Views/             # Templates PHP
├── public/
│   └── assets/
│       ├── css/app.css
│       └── js/            # kanban, panel, modal, api, etc.
├── data/
│   └── tarefas.db         # Banco SQLite (gerado em runtime)
├── storage/
│   ├── uploads/           # Anexos de projetos e tarefas
│   └── logs/              # Logs de erro
├── migrations/            # Scripts SQL de schema
└── docs/                  # Documentação de design
```

---

## Páginas

| Rota | Descrição |
|------|-----------|
| `/` | Kanban principal |
| `/colunas` | Gerenciamento de colunas |
| `/tarefas-padrao` | Grupos de tarefas reutilizáveis |
| `/arquivados` | Projetos arquivados |

---

## API REST (JSON)

Base: `/api/...`

Respostas no formato:

```json
{ "success": true, "data": { } }
{ "success": false, "error": "Mensagem em português" }
```

### Colunas

| Método | Rota | Ação |
|--------|------|------|
| GET | `/api/columns` | Listar colunas com projetos e tarefas ativos |
| GET | `/api/columns/all` | Listar todas as colunas (sem projetos) |
| POST | `/api/columns` | Criar coluna |
| PATCH | `/api/columns/{id}` | Atualizar nome/cor |
| PATCH | `/api/columns/reorder` | Reordenar colunas |
| DELETE | `/api/columns/{id}` | Excluir (projetos vão para a 1ª coluna) |

### Projetos

| Método | Rota | Ação |
|--------|------|------|
| POST | `/api/projects` | Criar projeto |
| GET | `/api/projects/{id}` | Detalhes do projeto |
| PATCH | `/api/projects/{id}` | Atualizar |
| PATCH | `/api/projects/move` | Mover/reordenar no Kanban |
| PATCH | `/api/projects/{id}/archive` | Arquivar |
| PATCH | `/api/projects/{id}/restore` | Restaurar |
| DELETE | `/api/projects/{id}` | Excluir permanentemente |
| GET | `/api/projects/archived` | Listar arquivados |

### Tarefas

| Método | Rota | Ação |
|--------|------|------|
| POST | `/api/tasks` | Criar tarefa |
| GET | `/api/tasks/{id}` | Detalhes da tarefa |
| PATCH | `/api/tasks/{id}` | Atualizar |
| PATCH | `/api/tasks/reorder` | Reordenar no card |
| PATCH | `/api/tasks/{id}/complete` | Marcar como concluída (data = hoje) |
| DELETE | `/api/tasks/{id}` | Excluir permanentemente |

### Tarefas padrão

| Método | Rota | Ação |
|--------|------|------|
| GET | `/api/task-templates` | Listar grupos |
| POST | `/api/task-templates` | Criar grupo |
| PATCH | `/api/task-templates/{id}` | Atualizar grupo |
| DELETE | `/api/task-templates/{id}` | Excluir grupo |
| POST | `/api/task-templates/{id}/clone` | Clonar grupo |
| POST | `/api/task-templates/{id}/items` | Adicionar item |
| PATCH | `/api/task-template-items/{id}` | Atualizar item |
| DELETE | `/api/task-template-items/{id}` | Excluir item |
| PATCH | `/api/task-templates/{id}/items/reorder` | Reordenar itens |

### Anexos

| Método | Rota | Ação |
|--------|------|------|
| POST | `/api/attachments` | Upload (`multipart/form-data`) |
| GET | `/api/attachments/{id}/download` | Download |
| DELETE | `/api/attachments/{id}` | Excluir |

---

## Regras de negócio

- **Progresso:** `tarefas concluídas / total × 100` (0% se não houver tarefas)
- **Concluir tarefa:** botão ✓ define `completion_date` como a data de hoje
- **Arquivar:** projeto some do Kanban, mas tarefas permanecem vinculadas
- **Excluir projeto:** remove tarefas (cascade) e todos os arquivos do disco
- **Excluir coluna:** projetos são movidos para a primeira coluna
- **Upload:** máximo de **20 MB** por arquivo

### Tipos de arquivo permitidos

`jpg`, `jpeg`, `png`, `gif`, `webp`, `zip`, `pdf`, `txt`, `xls`, `xlsx`, `doc`, `docx`

---

## Modelo de dados

- `columns` — colunas do Kanban (nome, cor, posição)
- `projects` — projetos vinculados a uma coluna
- `tasks` — tarefas vinculadas a um projeto
- `attachments` — anexos de projetos ou tarefas
- `task_templates` / `task_template_items` — grupos de tarefas reutilizáveis

Scripts em `migrations/001_initial.sql` e `migrations/002_task_templates.sql`.

---

## Fora de escopo

- Autenticação / multi-usuário
- Deploy em produção
- Notificações, comentários ou histórico de alterações

---

## Licença

Projeto de uso pessoal/local. Sem licença definida no momento.

---

## Autor

[alian87](https://github.com/alian87)
