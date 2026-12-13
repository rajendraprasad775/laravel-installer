<?php

/*
 * Purchase-code check for apps using rklabs/laravel-installer.
 *
 * Upload this one file to a server you control (HTTPS), then put its address in the
 * app's config/installer.php as license.verify_url. Never ship it inside your item.
 *
 * Environment variables on that server:
 *   ENVATO_TOKEN          Personal token from https://build.envato.com/my-apps/ with the
 *                         "View your items' sales history" permission.
 *   ENVATO_ITEM_ID        Your CodeCanyon item ID. Envato assigns it when you upload the item;
 *                         until it is set, real purchase codes are refused (HTTP 503).
 *   REVIEW_PURCHASE_CODE  Optional. A made-up code in purchase-code format (run `uuidgen`) for the
 *                         Envato reviewer; give it in the submission notes and remove it after approval.
 *   ACTIVATION_LOG        Optional. Path to a CSV file; each successful check is logged as
 *                         time, masked code, domain, app version. Keep it outside the web root.
 *
 * Request:  GET ?code=<purchase code>[&domain=<host>&version=<app version>]
 * Answers:  200 {buyer, license, sold_at, supported_until, item:{id,name}}
 *           404 unknown code or another item · 429 too many requests · 502/503 server problem
 */

declare(strict_types=1);

header('Content-Type: application/json');

function reply(int $status, array $body): never
{
    http_response_code($status);
    exit(json_encode($body));
}

function logActivation(string $code): void
{
    $file = (string) getenv('ACTIVATION_LOG');
    if ($file === '') {
        return;
    }

    $clean = static fn (string $value): string => substr(preg_replace('/[^A-Za-z0-9.:_-]/', '', $value) ?? '', 0, 100);
    $row = [gmdate('c'), substr($code, 0, 8).'-…-'.substr($code, -4), $clean((string) ($_GET['domain'] ?? '')), $clean((string) ($_GET['version'] ?? ''))];

    @file_put_contents($file, implode(',', $row).PHP_EOL, FILE_APPEND | LOCK_EX);
}

// 10 checks per minute per visitor
$window = sys_get_temp_dir().'/license-'.hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '').intdiv(time(), 60));
if (is_file($window) && filesize($window) >= 10) {
    reply(429, ['error' => 'Too many requests']);
}
file_put_contents($window, '.', FILE_APPEND);

$code = $_GET['code'] ?? '';
if (! is_string($code) || ! preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD', $code)) {
    reply(404, ['error' => 'Not found']);
}

$itemId = trim((string) getenv('ENVATO_ITEM_ID'));

// Envato reviewer: no real purchase exists before approval.
$reviewCode = trim((string) getenv('REVIEW_PURCHASE_CODE'));
if ($reviewCode !== '' && hash_equals(strtolower($reviewCode), strtolower($code))) {
    logActivation($code);
    reply(200, [
        'buyer' => 'envato-reviewer',
        'license' => 'Regular License',
        'sold_at' => gmdate('c'),
        'supported_until' => null,
        'item' => ['id' => $itemId !== '' ? (int) $itemId : null, 'name' => 'Review copy'],
    ]);
}

// Without the item ID, a purchase code for any other product would pass.
if ($itemId === '') {
    reply(503, ['error' => 'License server is not configured yet']);
}

$curl = curl_init('https://api.envato.com/v3/market/author/sale?code='.rawurlencode($code));
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer '.getenv('ENVATO_TOKEN'), 'User-Agent: License check'],
]);
$sale = json_decode((string) curl_exec($curl), true);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

if ($status === 404) {
    reply(404, ['error' => 'Not found']);
}
if ($status !== 200 || ! is_array($sale)) {
    reply(502, ['error' => 'Envato is unavailable']);
}
if ((string) ($sale['item']['id'] ?? '') !== $itemId) {
    reply(404, ['error' => 'Not found']);
}

logActivation($code);

// Only what the app stores; never the sale amount or the rest of the record.
reply(200, [
    'buyer' => $sale['buyer'] ?? null,
    'license' => $sale['license'] ?? null,
    'sold_at' => $sale['sold_at'] ?? null,
    'supported_until' => $sale['supported_until'] ?? null,
    'item' => ['id' => $sale['item']['id'], 'name' => $sale['item']['name'] ?? null],
]);
