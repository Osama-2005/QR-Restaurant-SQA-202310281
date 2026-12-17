#!/usr/bin/env bash
# Creates the labels of the defect workflow (SQA plan section 9) with the GitHub CLI.
# Run once, from the repository folder, after "gh auth login":   bash ci/setup-labels.sh
set -e

label() { gh label create "$1" --color "$2" --description "$3" --force; }

# Type
label "type: defect"          "d73a4a" "A defect (bug)"
label "type: change-request"  "0e8a16" "A change request"

# Severity = impact on the system (set by the reporter, checked at triage)
label "severity: S1-critical" "b60205" "Order/bill data lost or wrong, security breach, system down"
label "severity: S2-major"    "d93f0b" "A main feature does not work, no workaround"
label "severity: S3-minor"    "fbca04" "Works with a workaround"
label "severity: S4-trivial"  "c5def5" "Cosmetic or text"

# Priority = order of fixing (set at triage by the QA lead)
label "priority: P1-high"     "5319e7" "Fix in this release"
label "priority: P2-medium"   "8a63d2" "Fix in the next release"
label "priority: P3-low"      "d4c5f9" "Fix when time allows"

# Source
label "sonarqube"             "1f6feb" "Created from a SonarQube issue"
label "dependencies"          "0366d6" "Dependency update (Dependabot)"
label "ai-assisted"           "bfdadc" "Contains AI-assisted code (reviewed by a human)"

echo "Labels created."
