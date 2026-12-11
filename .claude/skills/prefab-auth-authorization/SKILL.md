---
name: prefab-auth-authorization
description: Implement and review Prefab PHP user management, password and social login, permissions, session security, protected routes, OAuth 2.0 and OpenID Connect identity-provider integrations.
---

# Prefab Auth and Authorization

1. Inspect the existing user schema, authentication/session setup, authorization definitions, routes, composer.lock and matching package APIs. Reuse the host's configured managers; do not create a second user table or authentication system.
2. Map existing user IDs, identifiers, password hashes and attributes with Users. Use Auth for identity/session handling and Permissions for authorization. Verify the configured provider, session isolation and logout behavior. Use supported social provider APIs rather than assuming every provider is released.
3. Define named permissions and enforce them on the server for every protected action, including object-level ownership or tenant checks. Understand the user override, group permission and definition-default precedence; do not substitute hidden buttons for authorization.
4. Use supported Routes middleware or verified fluent auth()/can() extensions when available. Preserve CSRF, password hashing, session regeneration, secure cookies, safe redirects and rate limiting; never log credentials or tokens.
5. Use Auth Server only when the application acts as an OAuth/OIDC provider, not merely a client. Verify actual PHP/dependency compatibility before install. Configure exact redirect URIs, consent, claims, keys, supported scopes, token expiry and issuer; protect signing keys and verify protocol behavior.
6. Test invalid credentials, expired sessions, denied permissions, group/override behavior, cross-user access, CSRF and social/OIDC failure paths where applicable. Distinguish documented features from tested behavior.

References: [Users](https://github.com/tihloh/prefab-php/tree/main/packages/users), [Auth](https://github.com/tihloh/prefab-php/tree/main/packages/auth), [Permissions](https://github.com/tihloh/prefab-php/tree/main/packages/permissions), [Auth Server](https://github.com/tihloh/prefab-php/tree/main/packages/auth-server), [Groups](https://github.com/tihloh/prefab-php/blob/main/docs/groups.md).
