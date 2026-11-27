# Pulso: monitor de automações n8n

Painel que recebe as execuções dos seus workflows n8n por webhook, guarda tudo em SQL e mostra
o que importa: **tem alguma automação falhando agora?**, taxa de sucesso, tempo de resposta
(média e p95), histórico por workflow e alertas com aviso em Slack, Discord ou Google Chat.

![Painel do Pulso com duas automações falhando, métricas do período, gráfico e faixas de pulso por workflow](docs/screenshots/dashboard.png)

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/execution-detail.png" alt="Painel lateral com o erro e o payload de uma execução"></td>
    <td width="50%"><img src="docs/screenshots/dashboard-dark.png" alt="Painel no modo escuro"></td>
  </tr>
  <tr>
    <td align="center">Detalhe de uma execução, com o nó que falhou e o payload enviado</td>
    <td align="center">Modo escuro automático</td>
  </tr>
</table>

- **Backend:** Laravel 13 (PHP 8.4), API versionada (`/api/v1`), Eloquent Resources, PostgreSQL
- **Frontend:** React 19 + TypeScript + Vite, gráficos em SVG puro (sem biblioteca de charts)
- **Infra:** Docker Compose (Postgres, FrankenPHP, Nginx, agendador) e um n8n opcional com os workflows de exemplo já importados
- **Testes:** 22 testes de feature (PHPUnit) cobrindo ingestão, alertas, métricas e limpeza

## O que o projeto demonstra

- **Integração real com n8n:** workflows versionados em JSON (Error Trigger + HTTP Request) que se importam sozinhos na subida.
- **API bem desenhada:** validação com Form Request, token comparado em tempo constante, idempotência, paginação e Resources.
- **Regra de negócio com concorrência:** um alerta por workflow, aberto na primeira falha e resolvido no próximo sucesso, protegido por lock contra webhooks simultâneos.
- **Infra reproduzível:** `make up-n8n` sobe 5 serviços com healthchecks, migrações automáticas e imagem PHP rodando sem root.
- **Frontend com cuidado de produto:** responsivo, modo escuro, foco visível, `prefers-reduced-motion` e textos de erro que dizem o que fazer.

## Subir em 1 comando

```bash
make up-n8n     # banco + API + agendador + painel + n8n com workflows de exemplo
```

| Serviço | URL |
| --- | --- |
| Painel | http://localhost:8088 |
| n8n | http://localhost:5678 (crie o usuário na primeira visita) |

Sem o n8n local, use `make up`. O `make setup` gera o `.env` com `APP_KEY` e `MONITOR_TOKEN`
aleatórios. Na primeira subida o painel vem com 7 dias de dados de exemplo (`SEED_DEMO=true`);
com o n8n rodando, o workflow demo envia uma execução por minuto, e cerca de 1 em cada 4 falha de propósito.

## Como o n8n se conecta

O n8n envia cada execução para `POST /api/v1/webhooks/n8n` com o cabeçalho `X-Monitor-Token`.
Os dois workflows em [`n8n/workflows`](n8n/workflows) mostram os dois lados:

1. **Pulso: reportar falhas** usa o *Error Trigger* e envia o erro, o nó que falhou e a mensagem.
   Configure-o como *Error Workflow* nos workflows que quiser monitorar.
2. **Demo: importar pedidos** é um workflow de exemplo. O último nó (HTTP Request) reporta o sucesso e
   pode ser copiado para o fim dos seus workflows. Ele usa `onError: continueRegularOutput`, então se o
   monitor cair o seu workflow segue normalmente.

Corpo aceito:

```json
{
  "workflow_id": "abc123",
  "workflow_name": "Sincronizar leads",
  "execution_id": "9001",
  "status": "success",
  "started_at": "2026-11-27T10:00:00-03:00",
  "finished_at": "2026-11-27T10:00:02-03:00",
  "error_message": null,
  "error_node": null,
  "payload": { "qualquer": "coisa" }
}
```

Só `workflow_id`, `workflow_name` e `status` (`success` ou `error`) são obrigatórios.
Reenviar a mesma `execution_id` atualiza o registro, sem duplicar.

## Alertas

- A **primeira falha** abre um alerta para o workflow. As seguintes só incrementam o contador.
- Ao chegar em `MONITOR_ALERT_THRESHOLD` falhas seguidas, envia uma mensagem para `MONITOR_ALERT_WEBHOOK_URL`
  (o corpo tem `text` e `content`, então Slack, Discord e Google Chat funcionam sem adaptação).
- O **próximo sucesso resolve o alerta** e avisa que o workflow voltou a funcionar. Também dá para resolver pelo painel.
- Um lock de cache evita alertas duplicados quando dois webhooks do mesmo workflow chegam juntos.

## API

| Método | Rota | Descrição |
| --- | --- | --- |
| POST | `/api/v1/webhooks/n8n` | Recebe uma execução (exige `X-Monitor-Token`) |
| GET | `/api/v1/metrics/overview?hours=24` | KPIs do período e do período anterior |
| GET | `/api/v1/metrics/timeline?hours=24` | Sucessos e falhas por intervalo |
| GET | `/api/v1/workflows?hours=24` | Workflows com taxa de sucesso, duração e últimas execuções |
| GET | `/api/v1/executions?status=error&workflow_id=1` | Lista paginada |
| GET | `/api/v1/executions/{id}` | Detalhe com o payload enviado |
| GET | `/api/v1/alerts` | Alertas, abertos primeiro |
| PATCH | `/api/v1/alerts/{id}/resolve` | Resolve manualmente |

As rotas de leitura não têm autenticação, pensadas para rodar em rede interna ou atrás de um proxy
com login (Cloudflare Access, Basic Auth no Nginx). Só o webhook é protegido por token.

## Desenvolvimento sem Docker

```bash
cd backend && cp .env.example .env && php artisan key:generate \
  && php artisan migrate --seed          # SQLite, com dados de exemplo
# defina MONITOR_TOKEN no backend/.env para aceitar webhooks
make dev-api                             # API em :8010
make dev-web                             # Vite em :5173, com proxy de /api para a API
make test                                # PHPUnit
```

## Decisões de projeto

- **Idempotência no webhook:** `(workflow_id, n8n_execution_id)` é único e a gravação usa `updateOrCreate`.
  Retentativas do n8n não inflam as métricas.
- **UTC no banco:** o n8n manda horários com offset local, e tudo é convertido na entrada.
- **p95 sem funções do banco:** o cálculo usa `ORDER BY ... OFFSET`, então roda igual em SQLite e PostgreSQL.
- **Retenção:** `php artisan monitor:prune` (agendado às 03:00) apaga execuções antigas em lotes de 1.000.
- **Sem biblioteca de gráficos:** o gráfico de barras e as "faixas de pulso" por workflow são SVG e CSS, com rótulos para leitores de tela.
- **Atualização automática:** o painel consulta a API a cada 15 s e pausa quando a aba fica em segundo plano.

## Estrutura

```
backend/    Laravel (API, ações, jobs, testes)
frontend/   React + Vite
n8n/        Workflows de exemplo (JSON importável)
docs/       Screenshots do README
docker-compose.yml, Makefile, .env.example
```

## Licença

[MIT](LICENSE)
