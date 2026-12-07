<?php

declare(strict_types=1);

function credentialKey(string $setting): string|false
{
    $encoded = getenv($setting);
    $key = is_string($encoded) ? base64_decode($encoded, true) : false;

    return $key !== false && strlen($key) === SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES ? $key : false;
}

/** @return array{string|int, string, string|int, string, string, string} */
function credentialAccount(string $line, string $versions): array
{
    $account = json_decode($line, true);

    if (! is_array($account) || ! array_is_list($account) || count($account) !== 6) {
        exit(1);
    }

    [$id, $actorType, $actorId, $provider, $reference, $remoteId] = $account;

    if ((! is_string($id) && ! is_int($id)) || ! is_string($actorType)
        || (! is_string($actorId) && ! is_int($actorId)) || ! is_string($provider)
        || ! is_string($reference) || ! is_string($remoteId)) {
        exit(1);
    }

    if (preg_match('/^k['.$versions.']-[0-9a-hjkmnp-tv-z]{26}$/D', $reference) !== 1) {
        exit(1);
    }

    return [$id, $actorType, $actorId, $provider, $reference, $remoteId];
}

function openCredential(string $bytes, string $binding, string $key): string
{
    $prefixLength = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;

    if (strlen($bytes) <= $prefixLength) {
        exit(1);
    }

    $credential = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
        substr($bytes, $prefixLength),
        $binding,
        substr($bytes, 0, $prefixLength),
        $key,
    );

    if ($credential === false) {
        exit(1);
    }

    return $credential;
}

function readCredential(string $path): string
{
    if (! is_file($path) || is_link($path)) {
        exit(1);
    }

    $bytes = file_get_contents($path);

    if ($bytes === false) {
        exit(1);
    }

    return $bytes;
}

/** @param array<string, true> $references */
function verifyCredentialFiles(string $folder, array $references): void
{
    if (! is_dir($folder)) {
        return;
    }

    foreach (new DirectoryIterator($folder) as $entry) {
        if ($entry->isDot()) {
            continue;
        }

        if (! isset($references[$entry->getFilename()]) || ! $entry->isFile() || $entry->isLink()) {
            exit(1);
        }
    }
}
