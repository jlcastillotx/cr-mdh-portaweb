# cr-mdh-portaweb

Aplicación del Portal Gobierno Nacional: frontend Next.js y backend Drupal headless. La construye y despliega el
**pipeline 2** (`portal-gob-<entorno>-app`) con `FROM` de las imágenes base de `cr-mdh-container-images`.

> **Estado actual: placeholders.** Ambas carpetas contienen aplicaciones mínimas para validar el pipeline, los ALB,
> los grupos de seguridad y la conectividad con Aurora y OpenSearch en dev. Se reemplazan por el código real
> conservando el contrato de abajo.

| Carpeta | Imagen ECR | Servicios ECS | Puerto | Salud (target group) |
|---|---|---|---|---|
| `nextjs/` | `nextjs-app` | `nextjs-public`, `nextjs-editor`, `nextjs-private` (misma imagen, rol en `APP_ROLE`) | 3000 | `GET /api/health` → 200 |
| `drupal/` | `drupal-app` | `drupal` | 80 | `GET /health` → 200 |

## Contrato con la infraestructura (no romper)

- Cada carpeta es el contexto de construcción (`nextjs_context = "nextjs"`, `drupal_context = "drupal"` en el IaC).
- Cada `Dockerfile` empieza con `ARG BASE_IMAGE` y `FROM ${BASE_IMAGE}`.
- `nextjs/` necesita `package.json` y `package-lock.json` (el pipeline ejecuta `npm ci`). Corre `lint`, `test` y
  `test:a11y` solo si existen esos scripts; si fallan, no se construye la imagen.
- El escaneo de ECR bloquea imágenes con hallazgos `CRITICAL`.
- Variables que recibe Next.js: `APP_ROLE` (`public`, `editor`, `private`), `DRUPAL_BASE_URL` (ALB interno
  :8080 solo lectura, :8081 editor, :8082 privado), `PORT`, y como secretos `DRUPAL_*_TOKEN` y `OIDC_CLIENT_SECRET`.
- Variables que recibe Drupal: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `MEDIA_BUCKET`,
  `AWS_REGION`, `OPENSEARCH_ENDPOINT`, `OPENSEARCH_USER`, `OPENSEARCH_PASSWORD`, `AKAMAI_PURGE_CREDENTIALS`.
- Sin secretos en el repositorio: todo llega desde Secrets Manager.

## Disparo del pipeline

Next.js y Drupal comparten este repositorio. Los orígenes del pipeline filtran por ruta (`nextjs/**` y
`drupal/**`). Un push que toque ambas carpetas puede iniciar dos ejecuciones; la segunda reutiliza las imágenes
ya construidas del mismo commit.

## Probar en local

```bash
# Requiere las imágenes base construidas en local (ver cr-mdh-container-images)
docker build --build-arg BASE_IMAGE=base-node:local -t nextjs-app:local nextjs
docker run --rm -p 3000:3000 -e APP_ROLE=public nextjs-app:local      # curl localhost:3000/api/health

docker build --build-arg BASE_IMAGE=base-php-drupal:local -t drupal-app:local drupal
docker run --rm -p 8080:80 drupal-app:local                            # curl localhost:8080/health
```
