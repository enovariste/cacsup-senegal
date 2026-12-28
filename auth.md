# Authentication

CACSUP Sénégal (https://cacsup-senegal.org) est un site vitrine public. **Aucun accès authentifié n'est requis** pour lire le contenu : pages, articles, médiathèque et flux RSS sont librement accessibles en lecture seule.

## Règles d'accès pour les machines

- **Contenu public** : accès libre, sans clé API ni jeton. Respectez les directives de `robots.txt` et les `RateLimit-*` headers renvoyés par le serveur.
- **Espace administration** (`/admin/`) : réservé aux administrateurs authentifiés par session. Les agents automatiques ne doivent pas y accéder ; il est exclu du sitemap et de `robots.txt`.
- **Aucune API publique** : le site n'expose pas d'endpoint REST, de MCP server ni de spec OpenAPI. Les seules interfaces machine sont les fichiers statiques de découverte (`/llms.txt`, `/sitemap.xml`, `/feed.xml`, `/.well-known/*`).

## Contact

Pour toute question relative à l'accès ou à la réutilisation du contenu : contact@cacsup-senegal.org
