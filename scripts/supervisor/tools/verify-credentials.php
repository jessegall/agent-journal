<?php

declare(strict_types=1);

require __DIR__.'/credential-files.php';

if (! isset($argv[1])) {
    exit(1);
}

$store = $argv[1];
$key = credentialKey('INTEGRATION_CREDENTIALS_KEY');

if ($key === false || ! is_dir($store)) {
    exit(1);
}

$references = [];
$inventory = hash_init('sha256');

while (($line = fgets(STDIN)) !== false) {
    [, $actorType, $actorId, $provider, $reference] = credentialAccount($line, '2');

    if (isset($references[$reference])) {
        exit(1);
    }

    $bytes = readCredential($store.'/'.$reference);
    $credential = openCredential($bytes, "{$reference}|{$actorType}:{$actorId}|{$provider}", $key);
    sodium_memzero($credential);
    $references[$reference] = true;
    hash_update($inventory, $line);
}

verifyCredentialFiles($store, $references);
sodium_memzero($key);
echo count($references), "\n", hash_final($inventory), "\n";
