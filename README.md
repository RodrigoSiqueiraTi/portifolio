# Projeto Portifolio - Rodrigo Siqueira

One-page em PHP para perfil de Analista de Dados, com foco em visual escuro premium, seguranca e performance.

## Executar localmente

```powershell
cd "C:\Users\Rodrigo PC\Documents\ProjetoPortifolioRodrigoSiqueira"
& "C:\xampp\php\php.exe" -S 127.0.0.1:8001 -t .
```

Acesse `http://127.0.0.1:8001`.

## Estrutura

- `index.php`: pagina one-page + backend do formulario.
- `assets/css/styles.css`: tema visual e responsividade.
- `assets/js/app.js`: menu mobile e animacoes leves.
- `storage/leads.csv`: registros de contato enviados.

## Seguranca

- Headers de seguranca e CSP.
- CSRF por sessao.
- Honeypot anti-bot.
- Rate limit simples por sessao.
- Sanitizacao/validacao server-side.
- Escape de saida para prevenir XSS refletido.

## Performance

- Sem bibliotecas externas pesadas.
- CSS e JS locais.
- Script com `defer`.
