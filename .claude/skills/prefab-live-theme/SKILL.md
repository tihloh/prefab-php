---
name: prefab-live-theme
description: Develop compact accessible Bootstrap websites, admin interfaces, CRUD forms, filters, dialogs and server-driven reactive components using Prefab Live and Theme.
---

# Prefab Live and Theme

1. Inspect the existing templates, Bootstrap version, installed Theme/Live APIs, theme policy, assets and component lifecycle. Preserve the application's presentation ownership. Use native Bootstrap and Prefab Theme components before adding custom equivalents.
2. Keep layouts compact without sacrificing readability, accessibility, responsive behavior or usable touch targets. Reuse data already rendered on the server; avoid redundant API calls. Use compact Upload buttons with hidden native file inputs, preserving form submission behavior.
3. For read-only filters, apply valid changes automatically; debounce text, avoid invalid ranges and stale responses. Never auto-submit destructive or unrelated form mutations. Reuse existing modal behavior; verify focus, scrolling and mobile keyboard usability.
4. For server-driven interactivity, use verified Live pf:model, pf:click, pf:submit, pf:error and pf:loading features. Register components and expose only intended #[Action] methods; protect identifiers with #[Locked] where supported. Configure signed snapshots and CSRF validation; do not trust client-provided state.
5. Use Input rules for normalization/validation where supported. Revalidate and authorize on every server-side save, including live actions; availability checks are not a substitute for database constraints. Escape untrusted output.
6. Check narrow and wide layouts, keyboard access, error and loading states, filter requests, unauthorized actions and form submission. Keep CSS/JS additions small and verify actual component behavior before reporting success.

References: [Live](https://github.com/tihloh/prefab-php/tree/main/packages/live), [Theme](https://github.com/tihloh/prefab-php/tree/main/packages/theme), [Input](https://github.com/tihloh/prefab-php/tree/main/packages/input), [UI recipes](https://github.com/tihloh/prefab-php/blob/main/docs/ui-recipes.md). Recipes are application-owned examples, not runtime pages; use public APIs rather than querying module tables.
