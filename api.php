<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Secrets et paramètres conservés uniquement côté serveur
const SECRET_STAGE_1 = 'NODE_6Z_SYNC';
const REF_STAGE_1    = 'NODE_0A_SYNC';
const FINAL_FLAG     = 'FLAG{B1TFUS10N_0P4QU3_3D_SYNTH}';

// Garde-fous contre les payloads abusifs ou le brute-force léger par session
const MAX_INPUT_BYTES    = 255;
const MAX_ATTEMPTS_WINDOW = 40;
const WINDOW_SECONDS     = 60;

function respondJson(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function checkRateLimit(): bool
{
    $now = time();
    $bucket = $_SESSION['ctf_rate'] ?? ['start' => $now, 'count' => 0];

    if (!is_array($bucket) || ($now - (int) ($bucket['start'] ?? 0)) >= WINDOW_SECONDS) {
        $bucket = ['start' => $now, 'count' => 0];
    }

    $bucket['count'] = (int) $bucket['count'] + 1;
    $_SESSION['ctf_rate'] = $bucket;

    return $bucket['count'] <= MAX_ATTEMPTS_WINDOW;
}

function xorEntropy(string $a, string $b): int
{
    $lenA = strlen($a);
    $lenB = strlen($b);
    $max  = max($lenA, $lenB);
    $sum  = 0;

    for ($i = 0; $i < $max; $i++) {
        $ca = $i < $lenA ? ord($a[$i]) : 0;
        $cb = $i < $lenB ? ord($b[$i]) : 0;
        $sum += ($ca ^ $cb);
    }

    return $sum;
}

function levDistanceSafe(string $a, string $b): int
{
    $lenA = strlen($a);
    $lenB = strlen($b);
    if ($lenA === 0) {
        return $lenB;
    }
    if ($lenB === 0) {
        return $lenA;
    }

    // La fonction native levenshtein() de PHP est limitée à 255 octets par chaîne ;
    // on utilise une programmation dynamique en O(n) au-delà.
    if ($lenA <= 255 && $lenB <= 255) {
        return levenshtein($a, $b);
    }

    $prev = range(0, $lenB);
    for ($i = 1; $i <= $lenA; $i++) {
        $curr = [$i];
        $ca = $a[$i - 1];
        for ($j = 1; $j <= $lenB; $j++) {
            $cost = ($ca === $b[$j - 1]) ? 0 : 1;
            $curr[$j] = min(
                $curr[$j - 1] + 1,
                $prev[$j] + 1,
                $prev[$j - 1] + $cost
            );
        }
        $prev = $curr;
    }

    return $prev[$lenB];
}

function calcResonance(string $a, string $b): float
{
    $lenA = strlen($a);
    $lenB = strlen($b);
    $max  = max($lenA, $lenB);
    if ($max === 0) {
        return 1.0;
    }

    $lev = max(0.0, 1.0 - (levDistanceSafe(strtolower($a), strtolower($b)) / $max));

    $min = min($lenA, $lenB);
    $samePos = 0;
    for ($i = 0; $i < $min; $i++) {
        if ($a[$i] === $b[$i]) {
            $samePos++;
        }
    }
    $similarity = $samePos / $max;

    $stableXor = 0;
    for ($i = 0; $i < $max; $i++) {
        $ca = $i < $lenA ? ord($a[$i]) : 0;
        $cb = $i < $lenB ? ord($b[$i]) : 0;
        if (($ca ^ $cb) === 0) {
            $stableXor++;
        }
    }
    $identity = $stableXor / $max;
    $mutation = 1.0 - $identity;

    $prefixLen = 0;
    for ($i = 0; $i < $min; $i++) {
        if ($a[$i] === $b[$i]) {
            $prefixLen++;
        } else {
            break;
        }
    }
    $prefix = $min > 0 ? ($prefixLen / $min) : 0.0;

    // Plus longue sous-chaîne commune (LCS)
    $best = 0;
    $dp = array_fill(0, $lenB + 1, 0);
    for ($i = 1; $i <= $lenA; $i++) {
        $next = array_fill(0, $lenB + 1, 0);
        $ca = $a[$i - 1];
        for ($j = 1; $j <= $lenB; $j++) {
            if ($ca === $b[$j - 1]) {
                $next[$j] = $dp[$j - 1] + 1;
                if ($next[$j] > $best) {
                    $best = $next[$j];
                }
            }
        }
        $dp = $next;
    }
    $lcs = $best / $max;

    return ($lev * 0.25)
        + ($similarity * 0.20)
        + ($identity * 0.20)
        + ($prefix * 0.15)
        + ($lcs * 0.10)
        + ((1.0 - $mutation) * 0.10);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, ['ok' => false, 'error' => 'Méthode non autorisée']);
}

if (!checkRateLimit()) {
    respondJson(429, ['ok' => false, 'message' => '> RATE LIMIT EXCEEDED.']);
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 8192) {
    respondJson(400, ['ok' => false, 'error' => 'Corps de requête invalide']);
}

$data = json_decode($raw, true);
if (!is_array($data) || !isset($data['stage'])) {
    respondJson(400, ['ok' => false, 'error' => 'Requête invalide']);
}

$stage = (string) $data['stage'];

switch ($stage) {
    case '1':
        if (!is_string($data['input'] ?? null)) {
            respondJson(400, ['ok' => false, 'error' => 'Champ input invalide']);
        }
        $input = trim($data['input']);
        if (strlen($input) > MAX_INPUT_BYTES) {
            respondJson(400, ['ok' => false, 'error' => 'Entrée trop longue']);
        }

        if (!hash_equals(SECRET_STAGE_1, $input)) {
            respondJson(200, ['ok' => false, 'message' => '> SIGNATURE REJECTED.']);
        }

        $token = substr($input, 5, 2);
        $_SESSION['ctf_s1_ok'] = true;
        $_SESSION['ctf_token'] = $token;
        $_SESSION['ctf_target_res'] = calcResonance(REF_STAGE_1, $input);
        $_SESSION['ctf_target_ent'] = xorEntropy(REF_STAGE_1, $input);

        respondJson(200, [
            'ok'      => true,
            'message' => '> HANDSHAKE VERIFIED.',
            'ref2'    => "galibier_{$token}_00",
            'prefix2' => "galibier_{$token}_"
        ]);

    case '2':
        if (empty($_SESSION['ctf_s1_ok'])) {
            respondJson(200, ['ok' => false, 'message' => '> STAGE 01 REQUIRED.']);
        }
        if (!is_string($data['input'] ?? null)) {
            respondJson(400, ['ok' => false, 'error' => 'Champ input invalide']);
        }

        $input = trim($data['input']);
        if (strlen($input) > MAX_INPUT_BYTES) {
            respondJson(400, ['ok' => false, 'error' => 'Entrée trop longue']);
        }

        $token = (string) ($_SESSION['ctf_token'] ?? '');
        $ref2  = "galibier_{$token}_00";
        $pref2 = "galibier_{$token}_";

        if (strlen($input) !== strlen($ref2) || !str_starts_with($input, $pref2)) {
            respondJson(200, ['ok' => false, 'message' => '> INVALID PAYLOAD SHAPE.']);
        }

        $res = calcResonance($ref2, $input);
        $ent = xorEntropy($ref2, $input);

        if ($res > 0.85 && $ent >= 1 && $ent <= 20) {
            $_SESSION['ctf_s2_ok'] = true;
            respondJson(200, [
                'ok'      => true,
                'message' => '> WATCHDOG BYPASSED.',
                'res'     => round($res, 4),
                'xor'     => $ent
            ]);
        }

        respondJson(200, ['ok' => false, 'message' => '> DRIFT OUT OF BOUNDS.']);

    case '3':
        if (empty($_SESSION['ctf_s1_ok']) || empty($_SESSION['ctf_s2_ok'])) {
            respondJson(200, ['ok' => false, 'message' => '> PREVIOUS STAGES REQUIRED.']);
        }
        if (!is_string($data['streamA'] ?? null) || !is_string($data['streamB'] ?? null)) {
            respondJson(400, ['ok' => false, 'error' => 'Flux streamA/streamB invalides']);
        }

        $streamA = $data['streamA'];
        $streamB = $data['streamB'];
        if (strlen($streamA) > MAX_INPUT_BYTES || strlen($streamB) > MAX_INPUT_BYTES) {
            respondJson(400, ['ok' => false, 'error' => 'Flux trop longs']);
        }

        $res = calcResonance($streamA, $streamB);
        $ent = xorEntropy($streamA, $streamB);

        $targetRes = (float) ($_SESSION['ctf_target_res'] ?? -1.0);
        $targetEnt = (int) ($_SESSION['ctf_target_ent'] ?? -1);

        if ($streamA !== $streamB && abs($res - $targetRes) < 1e-7 && $ent === $targetEnt) {
            respondJson(200, [
                'ok'   => true,
                'flag' => FINAL_FLAG
            ]);
        }

        respondJson(200, [
            'ok'      => false,
            'message' => '> HARMONIC ALIGNMENT INCOMPLETE.',
            'res'     => round($res, 4),
            'xor'     => $ent
        ]);

    default:
        respondJson(400, ['ok' => false, 'error' => 'Étape inconnue']);
}
