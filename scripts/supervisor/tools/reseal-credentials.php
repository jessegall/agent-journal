<?php

declare(strict_types=1);

require __DIR__.'/credential-files.php';

if (! isset($argv[1], $argv[2], $argv[3], $argv[4], $argv[5])) {
    exit(1);
}

[, $accounts, $isolated, $destination, $snapshot, $ownerId] = $argv;

if (! ctype_digit($ownerId)) {
    exit(1);
}

$destinationOwner = (int) $ownerId;
$destinationKey = credentialKey('INTEGRATION_CREDENTIALS_KEY');
$isolatedKey = credentialKey('SOURCE_CREDENTIALS_KEY');
$applicationKey = credentialKey('SOURCE_APPLICATION_KEY');

if (is_link($accounts) || is_link($isolated) || $destinationKey === false
    || ! chmod($destination, 0700) || ! chown($destination, $destinationOwner) || ! chmod($snapshot, 0700)) {
    exit(1);
}

$accountsKey = $applicationKey === false
    ? false
    : hash_hkdf('sha256', $applicationKey, strlen($applicationKey), 'journal integration credentials');

$original = [];
$replacement = [];
$references = [$accounts => [], $isolated => [], $destination => [], $snapshot => []];
$accountIds = [];

while (($line = fgets(STDIN)) !== false) {
    $account = credentialAccount($line, '12');
    [$id, $actorType, $actorId, $provider, $reference] = $account;

    if (isset($accountIds[$id])) {
        exit(1);
    }

    $source = findCredentialSource($reference, $accounts, $isolated);

    if (isset($references[$source][$reference]) || isset($references[$snapshot][$reference])) {
        exit(1);
    }

    $sourceKey = str_starts_with($reference, 'k1-') ? $accountsKey : $isolatedKey;

    if ($sourceKey === false) {
        exit(1);
    }

    $bytes = readCredential($source.'/'.$reference);
    $binding = "{$actorType}:{$actorId}|{$provider}";
    $credential = openCredential($bytes, "{$reference}|{$binding}", $sourceKey);
    retainCredentialSnapshot($snapshot.'/'.$reference, $bytes);
    $newReference = 'k2-'.substr(hash('sha256', $id.'|'.$reference), 0, 26);

    if (isset($references[$destination][$newReference])) {
        exit(1);
    }

    resealCredential(
        $destination.'/'.$newReference,
        "{$newReference}|{$binding}",
        $credential,
        $destinationKey,
        $destinationOwner,
    );
    sodium_memzero($credential);

    $references[$source][$reference] = true;
    $references[$snapshot][$reference] = true;
    $references[$destination][$newReference] = true;
    $accountIds[$id] = true;
    $original[] = $account;
    $account[4] = $newReference;
    $replacement[] = $account;
}

foreach ($references as $folder => $expected) {
    verifyCredentialFiles($folder, $expected);
}

emitReferenceTransaction($original, $replacement);

function findCredentialSource(string $reference, string $accounts, string $isolated): string
{
    $fromAccounts = file_exists($accounts.'/'.$reference) || is_link($accounts.'/'.$reference);
    $fromIsolated = file_exists($isolated.'/'.$reference) || is_link($isolated.'/'.$reference);

    if ($fromAccounts === $fromIsolated) {
        exit(1);
    }

    return $fromAccounts ? $accounts : $isolated;
}

function retainCredentialSnapshot(string $path, string $bytes): void
{
    if (file_exists($path) || is_link($path)) {
        if (! hash_equals(readCredential($path), $bytes)) {
            exit(1);
        }

        return;
    }

    writeCredential($path, $bytes, null);
}

function resealCredential(string $path, string $binding, string $credential, string $key, int $owner): void
{
    if (! file_exists($path) && ! is_link($path)) {
        $prefix = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($credential, $binding, $prefix, $key);
        writeCredential($path, $prefix.$sealed, $owner);
    }

    $restored = openCredential(readCredential($path), $binding, $key);

    if (! hash_equals($credential, $restored)) {
        exit(1);
    }

    sodium_memzero($restored);
}

function writeCredential(string $path, string $bytes, int|null $owner): void
{
    $pending = $path.'.pending';
    umask(0077);

    if (is_link($pending)) {
        exit(1);
    }

    $stream = fopen($pending, 'wb');

    if ($stream === false || fwrite($stream, $bytes) !== strlen($bytes)
        || ! fsync($stream) || ! fclose($stream) || ($owner !== null && ! chown($pending, $owner)) || ! rename($pending, $path)) {
        exit(1);
    }
}

/**
 * @param  list<array{string|int, string, string|int, string, string, string}>  $original
 * @param  list<array{string|int, string, string|int, string, string, string}>  $replacement
 */
function emitReferenceTransaction(array $original, array $replacement): void
{
    $before = bin2hex(json_encode($original, JSON_THROW_ON_ERROR));
    $after = bin2hex(json_encode($replacement, JSON_THROW_ON_ERROR));

    echo <<<SQL
        BEGIN;
        LOCK TABLE integration_accounts IN SHARE ROW EXCLUSIVE MODE;
        DO \$adoption\$
        DECLARE
            original jsonb := convert_from(decode('$before', 'hex'), 'UTF8')::jsonb;
            replacement jsonb := convert_from(decode('$after', 'hex'), 'UTF8')::jsonb;
            observed jsonb;
        BEGIN
            SELECT coalesce(jsonb_agg(jsonb_build_array(id, actor_type, actor_id, provider, credential_ref, remote_id)
                                     ORDER BY id), '[]'::jsonb)
            INTO observed FROM integration_accounts;
            IF observed = replacement THEN
                RETURN;
            END IF;
            IF observed IS DISTINCT FROM original THEN
                RAISE EXCEPTION 'The credential account inventory changed.';
            END IF;
            UPDATE integration_accounts AS account
            SET credential_ref = source.reference->>4
            FROM jsonb_array_elements(replacement) AS source(reference)
            WHERE account.id = source.reference->>0;
        END;
        \$adoption\$;
        COMMIT;
        SQL;
}
