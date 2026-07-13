# EstateHub — Real Estate Platform

A Laravel 13 + Inertia (Vue 3) real estate application. Browse property listings,
manage them as an agent, and capture buyer/renter inquiries. Containerised with
Docker and shipped to AWS ECS Fargate via GitHub Actions and Amazon ECR.

## Stack

- **Backend:** Laravel 13 (PHP 8.4)
- **Frontend:** Inertia.js + Vue 3 + Tailwind (via Laravel Breeze), built with Vite
- **Database:** MySQL 8
- **Cache / sessions / queue:** Redis (phpredis) — analytics page-views are recorded via a queued job
- **Auth & ACL:** Laravel Breeze (auth) + [spatie/laravel-permission](https://spatie.be/docs/laravel-permission) (roles/permissions)
- **Runtime image:** nginx + PHP-FPM + supervisor (web + queue worker) in a single container (port `8080`)
- **CI/CD:** GitHub Actions → Amazon ECR → Amazon ECS (Fargate)

## Architecture

The app follows **Domain-Driven Design with a screaming architecture**: each
bounded context is a top-level folder under `app/` that owns its full vertical
slice. Controllers are thin — they validate input, delegate to a **Service**
(business logic), and return an **API Resource**. Persistence lives behind a
**Repository interface** bound to an Eloquent implementation in a service provider.

```
app/
├── Properties/                 # Listings bounded context
│   ├── Models/Property.php
│   ├── Http/
│   │   ├── Controllers/PropertyController.php
│   │   ├── Requests/{Store,Update}PropertyRequest.php
│   │   └── Resources/PropertyResource.php
│   ├── Repositories/           # PropertyRepositoryInterface + Eloquent impl
│   ├── Services/PropertyService.php
│   └── Providers/PropertyServiceProvider.php
├── Inquiries/                  # Inquiries bounded context (same layout)
└── Models/User.php             # Auth user (Breeze) + spatie HasRoles
```

**Access control** is role-based via spatie and enforced as **route middleware**
(`role:agent|admin`), not in controllers. Resource ownership (an agent may only
edit their own listings) is enforced inside `PropertyService`.

Roles: `user` (default), `agent` (manage listings & inquiries), `admin` (everything).

## Local development

Requires Docker. The stack builds the production image and runs it against MySQL.

```bash
cp .env.example .env

# Build & start app + mysql + redis
docker compose up -d --build

# First boot runs migrations automatically (RUN_MIGRATIONS=true in compose).
# Seed demo data (admin, agents, listings, roles):
docker compose exec app php artisan db:seed
```

App: <http://localhost:8080>  ·  Health check: <http://localhost:8080/up>

Seeded accounts (password `password`):

| Role  | Email               |
|-------|---------------------|
| admin | admin@example.com   |
| user  | test@example.com    |

### Running tests & lint locally

```bash
docker compose exec app php artisan test
docker compose exec app ./vendor/bin/pint        # auto-fix style
```

## CI/CD

- **`.github/workflows/ci.yml`** — runs on every push/PR to `main`/`develop`:
  Pint (style), the Vite build, and `php artisan test` (SQLite in-memory).
- **`.github/workflows/deploy.yml`** — runs on push to `main`: builds the image,
  pushes it to ECR (tagged with the commit SHA + `latest`), runs migrations as a
  one-off Fargate task, then deploys a new task definition revision to the ECS
  service and waits for stability.

### One-time AWS setup

1. **ECR repository**

   ```bash
   aws ecr create-repository --repository-name realestate-app
   ```

2. **OIDC deploy role** — create an IAM role GitHub Actions can assume via OIDC
   (trust `token.actions.githubusercontent.com`, condition on your repo). Attach
   permissions for ECR push, `ecs:RegisterTaskDefinition`, `ecs:UpdateService`,
   `ecs:RunTask`, `ecs:DescribeServices/Tasks`, and `iam:PassRole` for the task
   roles. See [Configuring OpenID Connect in AWS](https://docs.github.com/en/actions/deployment/security-hardening-your-deployments/configuring-openid-connect-in-amazon-web-services).

3. **ECS cluster + service** — a Fargate cluster, a service fronted by an ALB
   that targets container port `8080` with health-check path `/up`. Register the
   initial task definition from `ecs/task-definition.json` (replace the
   `<ACCOUNT_ID>` / `<REGION>` placeholders and the secret ARNs).

4. **ElastiCache (Redis) — required.** The app uses Redis for cache, sessions,
   and the queue, so production needs a managed Redis instance:

   ```bash
   # Create a small single-node cluster (Valkey/Redis OSS engine) in the same VPC.
   aws elasticache create-cache-cluster \
     --cache-cluster-id realestate-redis \
     --engine redis \
     --cache-node-type cache.t4g.micro \
     --num-cache-nodes 1 \
     --security-group-ids <REDIS_SG_ID> \
     --cache-subnet-group-name <YOUR_CACHE_SUBNET_GROUP>
   ```

   - **Same VPC** as the ECS service, in private subnets.
   - **Security group:** allow inbound TCP **6379** *from the ECS task's security
     group* only (don't open it publicly).
   - Grab the cluster's **Primary/Configuration endpoint** hostname and store it
     in Secrets Manager as `realestate/redis_host` (the task def already
     references it; `REDIS_PORT=6379` and `REDIS_CLIENT=phpredis` are set as
     plain env). For a clustered setup, also set `REDIS_PASSWORD` if AUTH is on.
   - **TLS:** if you enable in-transit encryption, set `REDIS_SCHEME=tls` (add it
     to the task def env).

   > Without a reachable Redis endpoint the app will 500 on the first request
   > that touches cache/session — verify the SG path before deploying.

5. **Secrets** — store these in AWS Secrets Manager and reference them in the
   task definition's `secrets` block (already templated):

   | Secret name | Value |
   |---|---|
   | `realestate/app_key` | `php artisan key:generate --show` |
   | `realestate/db_host` · `db_name` · `db_user` · `db_password` | RDS MySQL details |
   | `realestate/redis_host` | ElastiCache primary endpoint hostname |

6. **GitHub configuration** — under repo *Settings → Secrets and variables → Actions*:

   | Type     | Name                     | Example                                   |
   |----------|--------------------------|-------------------------------------------|
   | Secret   | `AWS_DEPLOY_ROLE_ARN`    | `arn:aws:iam::123…:role/gha-deploy`       |
   | Variable | `AWS_REGION`             | `us-east-1`                               |
   | Variable | `ECR_REPOSITORY`         | `realestate-app`                          |
   | Variable | `ECS_CLUSTER`            | `realestate-cluster`                      |
   | Variable | `ECS_SERVICE`            | `realestate-service`                      |
   | Variable | `ECS_SUBNETS`            | `subnet-aaa,subnet-bbb`                   |
   | Variable | `ECS_SECURITY_GROUPS`    | `sg-xxxx`                                 |

### Migrations in production

The web container does **not** auto-migrate (avoids races across multiple
Fargate tasks). The deploy workflow runs migrations as a dedicated one-off task
before rolling out. Set `RUN_MIGRATIONS=true` only for single-instance setups.

### Scaling (from load-test findings)

Single small container, Redis-backed: ~**200–300 req/s** on dynamic pages with
**0 errors**; the analytics queue drains ~**10 jobs/s** per worker. Levers when
you outgrow that:

- **Web throughput** is bounded by PHP-FPM workers. Raise `pm.max_children` in
  `docker/php/www.conf` (each worker ≈ 30–50 MB RAM), and/or run **more ECS
  tasks behind the ALB** with target-tracking autoscaling (e.g. scale on CPU or
  ALB `RequestCountPerTarget`). This is the primary horizontal lever.
- **Analytics queue** is single-worker, one INSERT per job. Under heavy traffic:
  - **Add workers** — bump the `queue-worker` `numprocs` in
    `docker/supervisord.conf` (e.g. `numprocs=4`, plus
    `process_name=%(program_name)s_%(process_num)02d`), or run a **dedicated
    worker container / ECS service** (`php artisan queue:work --queue=analytics`)
    scaled independently of the web tier.
  - **Batch** — buffer visits and bulk-insert (e.g. a job that writes N rows at
    once) to cut per-row commit overhead.
  - **Sample** — under very high volume, record a fraction of hits.
- **Public-page caching** — the listings page is largely cacheable for anonymous
  users; front it with **Cloudflare** or a response cache for the biggest win.
- **Redis** — a single `cache.t4g.micro` handles this easily; scale the node
  size or add a replica only if cache/session/queue ops become the ceiling.

## Key routes

| Method | URI                                  | Access            |
|--------|--------------------------------------|-------------------|
| GET    | `/properties`                        | public            |
| GET    | `/properties/{id}`                   | public            |
| POST   | `/properties/{id}/inquiries`         | public            |
| GET    | `/properties/create`                 | agent / admin     |
| POST   | `/properties`                        | agent / admin     |
| GET    | `/properties/{id}/edit`              | agent / admin     |
| PUT    | `/properties/{id}`                   | owner / admin     |
| DELETE | `/properties/{id}`                   | owner / admin     |
