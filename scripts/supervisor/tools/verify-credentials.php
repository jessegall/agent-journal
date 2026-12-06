<?php

declare(strict_types=1);

if (! isset($argv[1])) {
    exit(1);
}

$store = $argv[1];
$encoded = getenv('INTEGRATION_CREDENTIALS_KEY');
$key = is_string($encoded) ? base64_decode($encoded, true) : false;

if ($key === false || strlen($key) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
    exit(1);
}

$references = [];
$inventory = hash_init('sha256');
$prefixLength = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;

while (($line = fgets(STDIN)) !== false) {
    $account = json_decode($line, true);

    if (! is_array($account) || ! array_is_list($account) || count($account) !== 6) {
        exit(1);
    }

    [, $actorType, $actorId, $provider, $reference] = $account;

    if (! is_string($actorType) || (! is_string($actorId) && ! is_int($actorId)) || ! is_string($provider)) {
        exit(1);
    }

    if (! is_string($reference) || preg_match('/^k2-[0-9a-hjkmnp-tv-z]{26}$/D', $reference) !== 1) {
        exit(1);
    }

    if (isset($references[$reference])) {
        exit(1);
    }

    $path = $store.'/'.$reference;

    if (! is_file($path) || is_link($path)) {
        exit(1);
    }

    $bytes = file_get_contents($path);

    if ($bytes === false || strlen($bytes) <= $prefixLength) {
        exit(1);
    }

    $boundTo = "{$reference}|{$actorType}:{$actorId}|{$provider}";
    $credential = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
        substr($bytes, $prefixLength),
        $boundTo,
        substr($bytes, 0, $prefixLength),
        $key,
    );

    if ($credential === false) {
        exit(1);
    }

    sodium_memzero($credential);
    $references[$reference] = true;
    hash_update($inventory, $line);
}

foreach (new DirectoryIterator($store) as $entry) {
    if ($entry->isDot()) {
        continue;
    }

    if (! isset($references[$entry->getFilename()]) || ! $entry->isFile() || $entry->isLink()) {
        exit(1);
    }
}

sodium_memzero($key);
echo count($references), "\n", hash_final($inventory), "\n";
