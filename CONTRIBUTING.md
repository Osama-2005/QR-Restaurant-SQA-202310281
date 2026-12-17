# How changes are made in this repository

This is the change-control process of the SQA plan (section 6, IEEE 828). Every change follows it,
including changes to the pipeline and to the documents.

## 1. Flow of a change

```
change request (issue) -> branch -> commits -> pull request -> pipeline + review -> merge -> release tag
```

1. Open an issue with the **Change request** or **Defect report** template. It gets a number, for example #12.
2. Create a branch from `main`: `type/short-description`, for example `fix/bill-rounding` or `ci/coverage-gate`.
3. Commit with Conventional Commits (below).
4. Open a pull request into `main`, write `Closes #12` in it, and fill in the checklist.
5. The pull request can be merged only when:
   - the required checks pass: `quality`, `docker-security`, `dependency-review`;
   - one approving review from another group member, and from the code owner (CODEOWNERS);
   - all review conversations are resolved and the branch is up to date with `main`.
6. After the merge the issue closes automatically. The card moves to **Verified** after the reporter
   checks the fix, then to **Closed**.

Direct pushes to `main` and force pushes are blocked.

## 2. Commit messages (Conventional Commits)

```
<type>: <summary in the imperative, max 72 characters>
```

| Type | Use |
|---|---|
| `feat` | new feature |
| `fix` | defect fix |
| `test` | tests only |
| `ci` | pipeline |
| `build` | Docker, Composer, dependencies |
| `docs` | documentation |
| `refactor` | code change without a new feature or fix |
| `chore` | anything else |

Examples: `fix: round the group bill share to 2 decimals`, `ci: fail the build when the quality gate fails`.

## 3. Versions, baselines and release tags

- Semantic versioning `vMAJOR.MINOR.PATCH` (see CHANGELOG.md).
- A **baseline** is an annotated tag on `main`: `v1.0.0` = baseline copied from the group project,
  `v1.1.0` = quality toolchain implemented.
- Before a tag: move the "Unreleased" part of CHANGELOG.md under the new version.

```
git tag -a v1.1.0 -m "Phase 2: quality toolchain implemented"
git push origin v1.1.0
```

## 4. Secrets

Never commit passwords or tokens. `.env` is ignored by Git. The SonarQube token is the GitHub secret `SONAR_TOKEN`.
