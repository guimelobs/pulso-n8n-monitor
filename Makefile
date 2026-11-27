.PHONY: setup up up-n8n down logs test dev-api dev-web

## Cria o .env com APP_KEY e MONITOR_TOKEN aleatórios (só se ainda não existir)
setup:
	@if [ ! -f .env ]; then \
		awk -v key="base64:$$(openssl rand -base64 32)" -v token="$$(openssl rand -hex 24)" \
			'/^APP_KEY=/ { print "APP_KEY=" key; next } /^MONITOR_TOKEN=/ { print "MONITOR_TOKEN=" token; next } { print }' \
			.env.example > .env; \
		echo ".env criado com chaves novas."; \
	fi

## Sobe banco, API, agendador e painel
up: setup
	docker compose up -d --build
	@echo "Painel: http://localhost:$$(grep '^WEB_PORT=' .env | cut -d= -f2)"

## Sobe tudo + um n8n local com os workflows de exemplo já importados
up-n8n: setup
	docker compose --profile n8n up -d --build
	@echo "Painel: http://localhost:$$(grep '^WEB_PORT=' .env | cut -d= -f2)"
	@echo "n8n:    http://localhost:$$(grep '^N8N_PORT=' .env | cut -d= -f2)"

down:
	docker compose --profile n8n down

logs:
	docker compose logs -f api web

test:
	cd backend && php artisan test --compact

## Desenvolvimento sem Docker: API em :8010 (SQLite) e Vite em :5173
dev-api:
	cd backend && php artisan serve --port=8010

dev-web:
	cd frontend && npm run dev
