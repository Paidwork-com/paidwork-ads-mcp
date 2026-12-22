<?php
/**
 * Builds the plugin ZIP for the OpenAI plugin directory (ChatGPT and Codex).
 *
 *   php scripts/build-openai-plugin.php           check the package and write dist/paidwork-ads-<version>.zip
 *   php scripts/build-openai-plugin.php --check   check only
 *
 * The archive holds the plugin root and nothing else: plugin.json, mcp.json, skills/ and assets/.
 * Hidden files and directories are left out, entry paths use forward slashes, and the output is the
 * same for the same input (sorted entries, fixed timestamps).
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$checkOnly = in_array('--check', $argv, true);
$errors = [];
$fail = static function (string $msg) use (&$errors): void {
    $errors[] = $msg;
};
$len = static fn (string $s): int => function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
$oneLine = static fn (string $s): bool => !preg_match('/[\r\n\t]/', $s);
$https = static fn ($u): bool => is_string($u) && preg_match('~^https://[^/@\s]+(/\S*)?$~', $u) === 1;

// ---- files that go into the archive ---------------------------------------------------------
$files = [];
foreach (['plugin.json', 'mcp.json'] as $f) {
    if (is_file("$root/$f")) {
        $files[] = $f;
    } else {
        $fail("$f is missing");
    }
}
foreach (['skills', 'assets'] as $dir) {
    if (!is_dir("$root/$dir")) {
        $fail("$dir/ is missing");
        continue;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file->isFile() || $file->isLink()) {
            continue;
        }
        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (preg_match('~(^|/)\.~', $rel)) {
            continue; // hidden file or directory
        }
        $files[] = $rel;
    }
}
sort($files, SORT_STRING);

// ---- plugin.json ------------------------------------------------------------------------------
$plugin = json_decode((string) @file_get_contents("$root/plugin.json"), true);
if (!is_array($plugin)) {
    $fail('plugin.json is not valid JSON');
    $plugin = [];
}
$name = (string) ($plugin['name'] ?? '');
$version = (string) ($plugin['version'] ?? '');
if (($plugin['$schema'] ?? '') !== 'https://agent-plugins.org/schemas/1.0.0/plugin.schema.json') {
    $fail('plugin.json: $schema must be the Agent Plugins 1.0.0 plugin schema');
}
if (!preg_match('/^(?!.*--)[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $name) || strlen($name) > 64) {
    $fail('plugin.json: name must be lowercase letters, digits and single hyphens, at most 64 characters');
}
if (!preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version)) {
    $fail('plugin.json: version must be a semantic version such as 1.0.0');
}
$description = (string) ($plugin['description'] ?? '');
if ($description === '' || $len($description) > 1024) {
    $fail('plugin.json: description is required, at most 1,024 characters');
}
if (trim((string) ($plugin['author']['name'] ?? '')) === '') {
    $fail('plugin.json: author.name is required');
}
if (isset($plugin['author']['url']) && !$https($plugin['author']['url'])) {
    $fail('plugin.json: author.url must be an HTTPS URL');
}
if (isset($plugin['homepage']) && !$https($plugin['homepage'])) {
    $fail('plugin.json: homepage must be an HTTPS URL');
}
if (count($plugin['keywords'] ?? []) > 25) {
    $fail('plugin.json: at most 25 keywords');
}

$openai = $plugin['extensions']['com.openai'] ?? [];
foreach (['apps', 'hooks'] as $banned) {
    if (isset($openai[$banned])) {
        $fail("plugin.json: extensions.com.openai.$banned is not allowed in a public submission");
    }
}
$ui = $openai['interface'] ?? [];
$limits = ['displayName' => 30, 'shortDescription' => 30, 'developerName' => 80];
foreach ($limits as $field => $max) {
    $v = (string) ($ui[$field] ?? '');
    if (trim($v) === '' || $len($v) > $max || !$oneLine($v)) {
        $fail("interface.$field is required, one line, at most $max characters");
    }
}
$long = (string) ($ui['longDescription'] ?? '');
if (trim($long) === '' || $len($long) > 4000) {
    $fail('interface.longDescription is required, at most 4,000 characters');
}
$categories = ['Productivity', 'Creativity', 'Developer Tools', 'Business & Operations', 'Data & Analytics',
    'Communication', 'Education & Research', 'Security', 'Finance', 'Healthcare', 'Travel', 'Entertainment', 'Other'];
if (!in_array($ui['category'] ?? '', $categories, true)) {
    $fail('interface.category must be one of: ' . implode(', ', $categories));
}
$caps = $ui['capabilities'] ?? [];
if (!is_array($caps) || count($caps) > 20) {
    $fail('interface.capabilities: a list of at most 20 entries');
} else {
    foreach ($caps as $c) {
        if (!is_string($c) || trim($c) === '' || $len($c) > 120 || !$oneLine($c)) {
            $fail('interface.capabilities: each entry is one non-empty line of at most 120 characters');
        }
    }
}
foreach (['websiteURL', 'supportURL', 'privacyPolicyURL', 'termsOfServiceURL'] as $field) {
    if (!$https($ui[$field] ?? null) || strlen($ui[$field]) > 1024) {
        $fail("interface.$field must be an HTTPS URL of at most 1,024 characters");
    }
}
$prompts = (array) ($ui['defaultPrompt'] ?? []);
$seen = [];
if (count($prompts) > 3) {
    $fail('interface.defaultPrompt: at most three prompts');
}
foreach ($prompts as $p) {
    $key = is_string($p) ? strtolower((string) preg_replace('/\s+/', ' ', trim($p))) : '';
    if ($key === '' || $len($p) > 128 || !$oneLine($p) || str_contains($p, '@') || isset($seen[$key])) {
        $fail('interface.defaultPrompt: each prompt is unique, one line, at most 128 characters, without @mentions');
    }
    $seen[$key] = true;
}
if (isset($ui['brandColor']) && !preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $ui['brandColor'])) {
    $fail('interface.brandColor must be a six-digit hex color');
}
foreach (['composerIcon', 'logo', 'composerIconDark', 'logoDark'] as $field) {
    if (!isset($ui[$field])) {
        if ($field === 'composerIcon' || $field === 'logo') {
            $fail("interface.$field is required");
        }
        continue;
    }
    $path = (string) $ui[$field];
    $rel = substr($path, 2);
    if (!str_starts_with($path, './') || str_contains($path, '..') || !in_array($rel, $files, true)) {
        $fail("interface.$field must start with ./ and point to a packaged file");
        continue;
    }
    if (!preg_match('/\.(png|jpe?g|webp|svg)$/i', $rel)) {
        $fail("interface.$field: PNG, JPEG, WebP or SVG only");
    } elseif (filesize("$root/$rel") > 5 * 1024 * 1024) {
        $fail("interface.$field: at most 5 MiB");
    } elseif (!preg_match('/\.svg$/i', $rel)) {
        $size = @getimagesize("$root/$rel");
        if (!$size || $size[0] !== $size[1] || $size[0] < 48 || $size[0] > 4096) {
            $fail("interface.$field: the image must be square, 48 to 4096 pixels");
        }
    }
}
if (isset($openai['onboardingSkill'])) {
    $path = (string) $openai['onboardingSkill'];
    if (!str_starts_with($path, './') || !in_array(substr($path, 2), $files, true)) {
        $fail('onboardingSkill must start with ./ and point to a packaged SKILL.md');
    }
}
$review = $openai['review'] ?? [];
foreach (['test_credentials', 'reviewer_instructions'] as $banned) {
    if (isset($review[$banned])) {
        $fail("review.$banned must not be in the package; it goes into the dashboard form");
    }
}
$cases = $review['test_cases'] ?? [];
foreach (['positive' => 5, 'negative' => 3] as $kind => $want) {
    $list = $cases[$kind] ?? [];
    if (count($list) !== $want) {
        $fail("review.test_cases.$kind: exactly $want cases");
    }
    foreach ($list as $n => $case) {
        $need = $kind === 'positive'
            ? ['description', 'prompt', 'tools_triggered', 'expected_behavior']
            : ['description', 'prompt'];
        foreach ($need as $field) {
            if (!is_string($case[$field] ?? null) || trim($case[$field]) === '') {
                $fail("review.test_cases.$kind." . ($n + 1) . ".$field must be a non-empty string");
            }
        }
    }
}
if (isset($review['commerce']) && !is_bool($review['commerce'])) {
    $fail('review.commerce must be true or false');
}

// ---- mcp.json ---------------------------------------------------------------------------------
$mcp = json_decode((string) @file_get_contents("$root/mcp.json"), true);
$servers = is_array($mcp) ? ($mcp['mcpServers'] ?? null) : null;
if (!is_array($servers) || count($servers) !== 1) {
    $fail('mcp.json: exactly one server under mcpServers');
} else {
    $server = reset($servers);
    $auth = $server['extensions']['com.openai']['auth'] ?? [];
    if (($server['type'] ?? '') !== 'streamable-http' || !$https($server['url'] ?? null)) {
        $fail('mcp.json: the server needs type "streamable-http" and an HTTPS url');
    }
    if (isset($server['headers']) && $server['headers'] !== []) {
        $fail('mcp.json: server headers are not allowed in a public submission');
    }
    if (!in_array($auth['type'] ?? '', ['none', 'oauth', 'mixed'], true)) {
        $fail('mcp.json: auth.type must be none, oauth or mixed');
    } elseif ($auth['type'] !== 'none') {
        $mode = $auth['client']['mode'] ?? '';
        if (!$https($auth['authorizationUrl'] ?? null) || !$https($auth['tokenUrl'] ?? null)) {
            $fail('mcp.json: auth.authorizationUrl and auth.tokenUrl must be HTTPS URLs');
        }
        if (!in_array($mode, ['provided', 'dcr', 'cimd'], true)) {
            $fail('mcp.json: auth.client.mode must be provided, dcr or cimd');
        }
        if ($mode === 'dcr' && !$https($auth['registrationUrl'] ?? null)) {
            $fail('mcp.json: dcr needs auth.registrationUrl');
        }
        if ($mode !== 'provided' && array_keys($auth['client']) !== ['mode']) {
            $fail('mcp.json: for dcr and cimd the client object holds only mode');
        }
    }
}

// ---- skills -----------------------------------------------------------------------------------
$skills = [];
foreach ($files as $f) {
    if (!preg_match('~^skills/([^/]+)/SKILL\.md$~', $f, $m)) {
        continue;
    }
    $text = (string) file_get_contents("$root/$f");
    if (!mb_check_encoding($text, 'UTF-8')
        || !preg_match('/\A---\r?\n(.*?)\r?\n---\r?\n(.*)\z/s', $text, $parts)) {
        $fail("$f: must be UTF-8 and start with YAML front matter between --- lines");
        continue;
    }
    $front = [];
    foreach (preg_split('/\r?\n/', $parts[1]) as $line) {
        if (preg_match('/^([A-Za-z_-]+):\s*(.*)$/', $line, $kv)) {
            $front[$kv[1]] = trim($kv[2], " \t\"'");
        }
    }
    $skillName = $front['name'] ?? '';
    $skillDescription = $front['description'] ?? '';
    if ($skillName === '' || isset($skills[$skillName])) {
        $fail("$f: name is required and unique within the plugin");
    }
    if ($skillDescription === '' || $len($skillDescription) > 1024) {
        $fail("$f: description is required, at most 1,024 characters");
    }
    if (trim($parts[2]) === '') {
        $fail("$f: the instructions must not be empty");
    }
    if (strlen("$name:$skillName") > 64) {
        $fail("$f: plugin name plus skill name must be 64 characters or fewer");
    }
    $skills[$skillName] = true;
}
if (!$skills) {
    $fail('skills/: at least one skills/<name>/SKILL.md is required');
}

// ---- nothing private in the package --------------------------------------------------------
foreach ($files as $f) {
    if (!preg_match('/\.(json|md|ya?ml|txt)$/i', $f)) {
        continue;
    }
    if (preg_match('/client_secret"?\s*[:=]|-----BEGIN [A-Z ]*PRIVATE KEY|\bpwk_(live|test)_[A-Za-z0-9]{8,}/', (string) file_get_contents("$root/$f"))) {
        $fail("$f: looks like it holds a secret; keys and client secrets never go into the package");
    }
}

if ($errors) {
    fwrite(STDERR, "Package check failed:\n - " . implode("\n - ", $errors) . "\n");
    exit(1);
}
echo 'Package check passed: ' . count($files) . ' files, ' . count($skills) . " skill(s).\n";
if ($checkOnly) {
    exit(0);
}

// ---- write the archive ------------------------------------------------------------------------
if (!class_exists('ZipArchive')) {
    fwrite(STDERR, "The PHP zip extension is needed to write the archive.\n");
    exit(1);
}
$dist = "$root/dist";
if (!is_dir($dist) && !mkdir($dist, 0777, true)) {
    fwrite(STDERR, "Cannot create dist/\n");
    exit(1);
}
$target = "$dist/$name-$version.zip";
$zip = new ZipArchive();
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot write dist/$name-$version.zip\n");
    exit(1);
}
$stamp = mktime(0, 0, 0, 1, 1, 2026);
foreach ($files as $f) {
    $zip->addFile("$root/$f", $f);
    $zip->setCompressionName($f, ZipArchive::CM_DEFLATE);
    if (method_exists($zip, 'setMtimeName')) {
        $zip->setMtimeName($f, $stamp);
    }
}
$zip->close();

$zip = new ZipArchive();
$zip->open($target);
echo "dist/$name-$version.zip (" . filesize($target) . " bytes)\n";
for ($i = 0; $i < $zip->numFiles; $i++) {
    $stat = $zip->statIndex($i);
    printf("  %7d  %s\n", $stat['size'], $stat['name']);
}
$zip->close();
