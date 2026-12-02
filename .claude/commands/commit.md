---
description: Crear un commit con el formato del proyecto (solo cuando yo lo pido)
argument-hint: [nota o alcance opcional]
allowed-tools: Bash(git status:*), Bash(git diff:*), Bash(git log:*), Bash(git add:*), Bash(git commit:*)
---

Crea un commit de los cambios actuales. Nota opcional del usuario: $ARGUMENTS

Este comando es la autorización explícita para hacer `git add` y `git commit` en esta ejecución. Fuera de este comando, los commits los hago yo a mano.

## Proceso

1. Revisa el estado: `git status`, `git diff` (staged y unstaged) y `git log -5 --oneline` para seguir el estilo del historial.
2. Si no hay cambios, avísame y termina.
3. **Archivos sensibles**: nunca agregues `.env`, `.env.*`, `credentials.json`, `.claude/settings.local.json` ni nada que parezca contener secretos o tokens. Si aparecen en los cambios, avísame y déjalos fuera.
4. Agrega solo los archivos relevantes por nombre (nunca `git add -A` ni `git add .`). Si hay cambios de temas distintos, propón dividirlos en varios commits y pregúntame antes de continuar.
5. Escribe el mensaje y crea el commit.
6. Muestra `git status` al final para confirmar.

## Formato del mensaje

Conventional commits, en inglés, en una sola línea corta (el historial usa este estilo):

```
<type>: <descripción en imperativo, minúsculas, sin punto final>
```

Tipos: `feat`, `fix`, `refactor`, `perf`, `test`, `docs`, `style`, `chore`.

Ejemplos del proyecto:
- `feat: add SalesCountWidget component and integrate it into Dashboard`
- `fix: prevent double submit in quick sale payment`
- `refactor: move cart sync logic to useCartLineSync`

Reglas:
- Describe el **qué y el porqué**, no una lista de archivos.
- Si el commit tiene varias partes relevantes, añade un cuerpo breve con viñetas tras una línea en blanco.
- Pasa el mensaje con HEREDOC para conservar el formato.
- Termina el mensaje con las líneas de atribución que indique el entorno de la sesión, si las hay.

## Prohibido

- `git push`, `git stash`, `git reset --hard`, `git rebase`, `git commit --amend` y `--no-verify`, salvo que lo pida expresamente.
- Si un hook de pre-commit falla, corrige el problema y crea un commit **nuevo**; no uses `--amend`.
- No cambies la configuración de git.
