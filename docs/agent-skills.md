# Prefab PHP agent skills

Use these optional, portable Agent Skills when developing a PHP application that consumes Prefab modules. They are development guidance, not Composer packages, application runtime features or project memory.

| Skill | Use for |
|---|---|
| [prefab-web-development](../.agents/skills/prefab-web-development/SKILL.md) | Build and refactor Prefab PHP websites, APIs and database-backed applications using Core, Routes and Input. Use for project setup, Composer dependencies, configuration, routing, validation, CRUD, migrations, database queries, diagnostics, integration planning and testing. |
| [prefab-auth-authorization](../.agents/skills/prefab-auth-authorization/SKILL.md) | Implement and review Prefab PHP user management, password and social login, permissions, session security, protected routes, OAuth 2.0 and OpenID Connect identity-provider integrations. |
| [prefab-live-theme](../.agents/skills/prefab-live-theme/SKILL.md) | Develop compact accessible Bootstrap websites, admin interfaces, CRUD forms, filters, dialogs and server-driven reactive components using Prefab Live and Theme. |
| [prefab-files-images](../.agents/skills/prefab-files-images/SKILL.md) | Implement secure uploads, attachments, storage, downloads, public and private file delivery, image transformations and cached variants in Prefab PHP sites. |
| [prefab-application-services](../.agents/skills/prefab-application-services/SKILL.md) | Add audit logs, external email or SMS, internal notifications, background execution and request throttling to Prefab PHP websites; review cross-module integrations and operational reliability. |
| [prefab-ai-development](../.agents/skills/prefab-ai-development/SKILL.md) | Integrate Prefab AI into PHP websites for chat, image understanding, embeddings, retrieval-augmented knowledge and bounded agent tool calling; check provider availability and implement safe application-owned persistence. |

## Repository memory skill (separate from Prefab module skills)

- [ai-policy](../.agents/skills/ai-policy/SKILL.md) is the optional memory interface for this repository. It reads and checkpoints the GitHub-backed project memory in [`.ai-policy/`](../.ai-policy/README.md) and the general policy in `tihloh/ai-policy`.
- Claude-compatible repository discovery uses the byte-identical [`.claude/skills/ai-policy/SKILL.md`](../.claude/skills/ai-policy/SKILL.md) mirror.
- This skill is not a Composer package, adds no runtime dependency, and creates no second memory store. Project sync is development-thread-only and requires `.ai-policy/config.yaml` to enable it on the accepted branch.

## Install or load

- For clients that discover .agents/skills, copy the desired skill directories into the consuming project's .agents/skills directory or a supported user-level skills directory.
- For Claude-compatible clients, use the identical directories in [.claude/skills](../.claude/skills/).
- For other Agent Skills-compatible clients, import the entire selected skill directory using the client's documented installation mechanism. If discovery is unavailable, explicitly ask the agent to read the relevant SKILL.md.
- Example: "Use prefab-web-development and prefab-auth-authorization to add protected CRUD routes to this existing PHP website."

These skills are not automatically installed in consuming projects by Composer. Client discovery and repository access vary. Consult the installed package version and source before implementing; links point to the upstream main branch for navigation. Do not install all modules by default.

## Maintenance

Treat .agents/skills as canonical and keep .claude/skills mirrors byte-identical. Update skill guidance when module responsibilities change; avoid duplicating API reference documentation. For Prefab module-development skills, keep both SKILL.md and agents/openai.yaml in each directory. The separate ai-policy skill is mirrored as SKILL.md only to match its upstream package. Prefab module-development skills do not store project memory; the ai-policy skill is the optional interface to the existing .ai-policy memory system.
