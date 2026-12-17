# Traceability matrix – objective / risk → metric → tool setting → evidence

SQA course 603490, Phase 2 – Osama Saleh (202310281). Updated from the empty template of SQA plan v1 (section 12),
as asked in Phase 1 feedback items 2, 3 and 7. Replace each `<link>` with the URL of your own evidence.

## Quality objectives (GQM)

| ID | Goal (ISO/IEC 25010:2023) | Question | Metric | Target |
|---|---|---|---|---|
| QO-01 | Functional suitability – correctness | Do the business rules (cart, order status, wait time) behave as specified? | Unit tests passed / run | 100% pass |
| QO-02 | Reliability – faultlessness | Does a change add bugs that can lose or corrupt orders? | New bugs; reliability rating on new code | 0; A |
| QO-03 | Performance efficiency – time behaviour | Is the menu fast enough for a customer at the table? | p95 response time (k6) | ≤ 3 s menu/order, ≤ 2 s status |
| QO-04 | Security – confidentiality, integrity | Does a change add vulnerabilities or vulnerable components? | New vulnerabilities; security rating; hotspots reviewed; CRITICAL image CVEs; vulnerable packages | 0; A; 100%; 0; 0 |
| QO-05 | Maintainability – testability | Is the logic covered by automated tests? | Line coverage (whole logic and new code) | ≥ 70% |
| QO-06 | Maintainability – modifiability | Is new code clean and not copied? | Maintainability rating on new code; duplicated lines on new code | A; ≤ 3% |
| QO-07 | Process quality – change control | Does every change to `main` go through review and checks? | Changes merged without PR / approval / green checks | 0 |

## Matrix

| Objective / risk | Metric and threshold | Tool setting that enforces it | Evidence |
|---|---|---|---|
| QO-01 | Tests passed = 100% | `quality.yml` step "Run PHPUnit with coverage" (fails on any failed test); required check `quality` | `<link to green run>` |
| QO-02, R-02 lost/duplicated orders | New bugs = 0; reliability A | SonarQube gate (`sonar.qualitygate.wait=true`) + `ci/sonar-gate.php` conditions 1, 3 | `<link to gate result>` |
| QO-04, R-05 unauthorised access (OWASP A01:2025, CWE-862) and injection (A05:2025, CWE-89, CWE-79) | New vulnerabilities = 0; security A; hotspots reviewed 100% | SonarQube gate + `ci/sonar-gate.php` conditions 2, 4, 6; quality profile Sonar way (PHP) | `<link to hotspot review>` |
| QO-04, R-10 vulnerable dependencies (A03:2025 supply chain, CWE-1395) | Vulnerable packages = 0; HIGH+ in new deps = 0 | `composer audit --locked`; `dependency-review-action` `fail-on-severity: high`; Dependabot weekly | `<link to dependabot PR / alert>` |
| QO-04, R-11 vulnerable base image (A02:2025 misconfiguration) | CRITICAL fixable CVEs = 0 | Trivy 0.35.0 `severity: CRITICAL`, `exit-code: 1`; non-root `USER www-data` | `<link to Trivy step>` |
| QO-05, R-03 wrong bill / R-06 wrong wait time | Coverage ≥ 70% (all logic) and on new code | `ci/check-coverage.php cobertura.xml 70`; `ci/sonar-gate.php` condition 7 | `<link to coverage>` |
| QO-06 | Maintainability A; duplications ≤ 3% on new code | `ci/sonar-gate.php` conditions 5, 8 | `<link to blocked PR>` |
| QO-07, R-09 process risk: unreviewed change | 0 merges without PR | Branch protection on `main`: PR required, 1 approval, code-owner review, required checks `quality`, `docker-security`, `dependency-review`, no force push | `<link to settings screenshot>` |
| R-12 secret leaked in Git (CWE-798) | Secrets pushed = 0 | GitHub secret scanning + push protection; `.env` in `.gitignore`; token only in GitHub secret | `<link to settings screenshot>` |
| QO-03, R-04 delayed live updates | p95 response time | k6 script `load/k6-load-test.js` (manual run, not in the pipeline – see implementation note, deviation D3) | `docs/load-test.md` |
