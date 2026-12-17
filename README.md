# QR Restaurant / Café Ordering System – Phase 2 (Osama Saleh, 202310281)

A web-based ordering system for restaurants and cafés. A customer scans the QR code on a table, views the menu, places an order, and follows the order status and the estimated waiting time on the phone. This repository is Osama's personal Phase 2 part of the project.

Course: 603406 Software Development and Documentation, University of Petra.
Group 2: Osama Saleh and Ubay Barakat.

## My user stories

| Story | What it does | Pages |
|---|---|---|
| US-01 View Menu | Shows the menu by category for the customer's table; staff can print table QR codes | `public/index.php`, `public/qr-codes.php` |
| US-02 Place Order | Cart and order placement | `public/cart.php`, `public/place-order.php` |
| US-04 Track Order Status | Shows the status of the order and refreshes it automatically | `public/order-status.php`, `public/api/order-status.php` |
| US-06 Estimate Waiting Time | Shows the estimated waiting time of the order | `public/order-status.php`, `public/api/order-status.php` |

Ubay's stories (US-03 kitchen, US-05 split bill, US-07 sales reports) are only placeholders here (`public/kitchen.php`, `public/bill.php`, `public/reports.php`). They are merged in Phase 3, see [docs/INTEGRATION.md](docs/INTEGRATION.md).

## Tech stack

- PHP 8.2 with PDO
- MySQL 8
- Bootstrap 5 and vanilla JavaScript (polling for the order status)
- Docker and Docker Compose
- PHPUnit 11
- Azure DevOps Pipelines
- Azure App Service (container) and Azure Database for MySQL

## Run locally

1. Install Docker Desktop.
2. Copy `.env.example` to `.env` and set your own values for the variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`. Never commit `.env`.
3. Start the system:
   ```
   docker compose up -d --build
   ```
4. Open:
   - App: http://localhost:8080
   - phpMyAdmin: http://localhost:8081
5. To open the menu of a table, use the QR page (`qr-codes.php`) or open `index.php?table=<token>` with a demo token from [database/schema.sql](database/schema.sql) (tables 1 to 5).
6. Stop the system:
   ```
   docker compose down
   ```
   **Warning:** `docker compose down -v` also deletes the database volume. The database is then created again from `database/schema.sql` at the next start.

## Tests

```
composer install
vendor/bin/phpunit
```

The pipeline runs the tests with coverage:

```
php -d pcov.directory=. vendor/bin/phpunit --log-junit test-results.xml --coverage-cobertura coverage.xml
```

Current result: 43 tests, 96.55% coverage. The CI coverage gate requires at least 70% (objective QO-05).

## SQA toolchain (course 603490, Phase 2)

This repository is Osama Saleh's personal Phase 2 repository for **Software Quality Management & Process
Improvement (603490)**. It implements the quality toolchain designed in the group SQA plan v1.

| Area | Tool | Where |
|---|---|---|
| Change control | GitHub: protected `main`, pull requests, reviews, CODEOWNERS, templates, release tags | `.github/`, `CONTRIBUTING.md`, `CHANGELOG.md` |
| Defect tracking | GitHub Issues + Projects board | `.github/ISSUE_TEMPLATE/`, `ci/setup-labels.sh` |
| CI quality pipeline | GitHub Actions | `.github/workflows/quality.yml` |
| Static analysis and quality gate | SonarQube Cloud (Set-up B) + custom gate as code | `sonar-project.properties`, `ci/sonar-gate.php` |
| Environment | Docker, Docker Compose | `Dockerfile`, `docker-compose.yml` |
| Supply chain | Dependabot, dependency review, composer audit, Trivy | `.github/dependabot.yml`, `quality.yml` |

Quality gate (Phase 1 design): new bugs = 0, new vulnerabilities = 0, reliability / security / maintainability
rating A on new code, security hotspots reviewed 100%, coverage on new code >= 70%, duplications on new code <= 3%.
See [docs/sqa/traceability-matrix.md](docs/sqa/traceability-matrix.md).

How to contribute: [CONTRIBUTING.md](CONTRIBUTING.md).

## Documentation

- [docs/INTEGRATION.md](docs/INTEGRATION.md): contract for merging Osama's and Ubay's work in Phase 3.
- [docs/deployment.md](docs/deployment.md): deployment architecture and steps for Azure.
- [docs/load-test.md](docs/load-test.md): k6 load test and its results.
- [docs/security-findings.md](docs/security-findings.md): the CRITICAL findings of the Trivy scan and how they were handled.
- [docs/dora-metrics.md](docs/dora-metrics.md): deployment frequency and lead time for changes.

## Work tracking

Work is tracked with GitHub Issues and the GitHub Projects board of this repository. Older commits
(before v1.0.0) reference Azure Boards work items as `AB#<id>` from course 603406.
