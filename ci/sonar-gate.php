<?php
/*
 * sonar-gate.php
 * "Custom quality gate as code": checks the quality gate designed in the SQA plan (Phase 1,
 * section 10.2) against the measures that SonarQube Cloud computed for this analysis.
 * It runs in the CI pipeline right after the SonarQube scan, and fails the build (exit 1)
 * if one condition is not met.
 *
 * Why: the gate conditions must be enforced exactly as designed. This script keeps them
 * under version control (they are reviewed in pull requests like code), and it works even
 * on a SonarQube Cloud plan where a custom quality gate cannot be created in the web UI.
 *
 * Usage (in CI):  SONAR_TOKEN=... PR_NUMBER=<number or empty> php ci/sonar-gate.php
 * Reads sonar.organization and sonar.projectKey from sonar-project.properties.
 */

// ---- The gate design: one line per condition, each traced to an objective or risk ----
// op: "<=" means the measure must be at most the threshold, ">=" at least.
// Ratings: 1 = A, 2 = B, 3 = C, 4 = D, 5 = E.
const CONDITIONS = [
    ['label' => 'New bugs (reliability issues)', 'metrics' => ['new_bugs', 'new_software_quality_reliability_issues'], 'op' => '<=', 'threshold' => 0,  'traces' => 'QO-02 Reliability, R-02'],
    ['label' => 'New vulnerabilities',           'metrics' => ['new_vulnerabilities', 'new_software_quality_security_issues'], 'op' => '<=', 'threshold' => 0, 'traces' => 'QO-04 Security, R-05'],
    ['label' => 'Reliability rating on new code','metrics' => ['new_reliability_rating', 'new_software_quality_reliability_rating'], 'op' => '<=', 'threshold' => 1, 'traces' => 'QO-02 Reliability'],
    ['label' => 'Security rating on new code',   'metrics' => ['new_security_rating', 'new_software_quality_security_rating'], 'op' => '<=', 'threshold' => 1, 'traces' => 'QO-04 Security, R-05'],
    ['label' => 'Maintainability rating on new code', 'metrics' => ['new_maintainability_rating', 'new_software_quality_maintainability_rating'], 'op' => '<=', 'threshold' => 1, 'traces' => 'QO-06 Maintainability'],
    ['label' => 'Security hotspots reviewed (%)','metrics' => ['new_security_hotspots_reviewed'], 'op' => '>=', 'threshold' => 100, 'traces' => 'R-05, OWASP A01/A05:2025'],
    ['label' => 'Coverage on new code (%)',      'metrics' => ['new_coverage'], 'op' => '>=', 'threshold' => 70, 'traces' => 'QO-05 Test coverage, R-03'],
    ['label' => 'Duplicated lines on new code (%)', 'metrics' => ['new_duplicated_lines_density'], 'op' => '<=', 'threshold' => 3, 'traces' => 'QO-06 Maintainability'],
];

// SONAR_HOST_URL can point to another server (for example a local test server)
define('SONAR_URL', getenv('SONAR_HOST_URL') ?: 'https://sonarcloud.io');

// Read "key=value" lines from sonar-project.properties
function readProperties(string $file): array
{
    $properties = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $properties[trim($key)] = trim($value);
    }
    return $properties;
}

// Call the SonarQube Web API and return the decoded JSON (or the error list)
function sonarGet(string $path, array $query, string $token): array
{
    $url = SONAR_URL . $path . '?' . http_build_query($query);
    $context = stream_context_create(['http' => [
        'header' => "Authorization: Bearer $token\r\n",
        'ignore_errors' => true,
        'timeout' => 30,
    ]]);
    $body = @file_get_contents($url, false, $context);
    $data = $body === false ? null : json_decode($body, true);
    if (!is_array($data)) {
        fwrite(STDERR, "SonarQube API call failed: $path\n" . ($body ?: '') . "\n");
        exit(1);
    }
    return $data;
}

// Reads the measures. Metric names differ between SonarQube versions/modes, so a name the
// server does not know is removed and the call is repeated (only names from CONDITIONS are tried).
function fetchMeasures(array $query, array $metrics, string $token): array
{
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $query['metricKeys'] = implode(',', $metrics);
        $data = sonarGet('/api/measures/component', $query, $token);

        if (!isset($data['errors'])) {
            return $data['component']['measures'] ?? [];
        }

        $message = $data['errors'][0]['msg'] ?? '';
        if (!preg_match('/metric keys are not found: (.+)$/', $message, $match)) {
            fwrite(STDERR, "SonarQube API error: $message\n");
            exit(1);
        }
        $unknown = array_map('trim', explode(',', $match[1]));
        echo "Not available on this server (ignored): " . implode(', ', $unknown) . "\n";
        $metrics = array_values(array_diff($metrics, $unknown));
    }
    fwrite(STDERR, "Could not read the measures from SonarQube.\n");
    exit(1);
}

// A "new code" measure is in "value" (new API) or in "period.value" (older API)
function measureValue(array $measure): ?float
{
    if (isset($measure['value'])) {
        return (float) $measure['value'];
    }
    if (isset($measure['period']['value'])) {
        return (float) $measure['period']['value'];
    }
    return null;
}

$token = getenv('SONAR_TOKEN') ?: '';
if ($token === '') {
    fwrite(STDERR, "SONAR_TOKEN is not set (add it as a GitHub secret).\n");
    exit(1);
}

$properties = readProperties(__DIR__ . '/../sonar-project.properties');
$projectKey = $properties['sonar.projectKey'] ?? '';

// new_lines_to_cover tells if the change has any line that tests can cover
$allMetrics = ['new_lines_to_cover'];
foreach (CONDITIONS as $condition) {
    $allMetrics = array_merge($allMetrics, $condition['metrics']);
}

$query = ['component' => $projectKey];
$prNumber = getenv('PR_NUMBER') ?: '';
if ($prNumber !== '') {
    $query['pullRequest'] = $prNumber;
    echo "Custom quality gate for pull request #$prNumber of $projectKey\n";
} else {
    $query['branch'] = 'main';
    echo "Custom quality gate for branch main of $projectKey\n";
}

$measures = [];
foreach (fetchMeasures($query, $allMetrics, $token) as $measure) {
    $measures[$measure['metric']] = measureValue($measure);
}

// A change with no coverable lines (for example only docs or CI files) has nothing to cover:
// SonarQube then reports 0% coverage, which must not fail the gate.
if (($measures['new_lines_to_cover'] ?? null) === 0.0) {
    unset($measures['new_coverage']);
}

$failed = 0;
printf("%-38s %-10s %-10s %-6s %s\n", 'Condition', 'Actual', 'Required', 'Result', 'Traces to');
echo str_repeat('-', 100) . "\n";

foreach (CONDITIONS as $condition) {
    // Use the first metric key this SonarQube version reports
    $actual = null;
    foreach ($condition['metrics'] as $metric) {
        if (isset($measures[$metric])) {
            $actual = $measures[$metric];
            break;
        }
    }

    $required = $condition['op'] . ' ' . $condition['threshold'];

    // No value means nothing to measure (for example no new lines to cover, no hotspots)
    if ($actual === null) {
        printf("%-38s %-10s %-10s %-6s %s\n", $condition['label'], 'n/a', $required, 'SKIP', $condition['traces']);
        continue;
    }

    $ok = $condition['op'] === '<=' ? $actual <= $condition['threshold'] : $actual >= $condition['threshold'];
    if (!$ok) {
        $failed++;
    }
    printf("%-38s %-10s %-10s %-6s %s\n", $condition['label'], round($actual, 2), $required, $ok ? 'OK' : 'FAIL', $condition['traces']);
}

echo str_repeat('-', 100) . "\n";
if ($failed > 0) {
    echo "Custom quality gate FAILED: $failed condition(s) not met.\n";
    exit(1);
}
echo "Custom quality gate PASSED.\n";
exit(0);
