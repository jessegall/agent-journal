<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Machines\Dto\MadeMachineKeys;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\MachineKeys;

/**
 * Makes the two Ed25519 keys of the journal and seals their secret halves.
 */
final readonly class MachineKeyMaker
{
    /**
     * What stands before the 32 bytes of an Ed25519 public key as the handshake shows it (SPKI).
     */
    private const string SPKI_HEADER = "\x30\x2a\x30\x05\x06\x03\x2b\x65\x70\x03\x21\x00";

    public function __construct(private StagedSeals $seals) {}

    /**
     * New keys, made and sealed outside the transaction; none when the journal has its keys.
     *
     * @return StagedSeal<MadeMachineKeys>
     */
    public function staged(): StagedSeal
    {
        return $this->seals->of($this->keysIfMissing(...));
    }

    /**
     * The digest of a public key as the handshake shows it, from its 32 bytes.
     */
    public static function digestOf(string $publicKey): string
    {
        return hash('sha256', self::SPKI_HEADER.$publicKey);
    }

    /**
     * Both keys, new: the journal's as PEM (PKCS#8), the order key as the 64 bytes of sodium in base64.
     *
     * @param  Closure(string, string): string  $seal
     * @return MadeMachineKeys
     */
    public function make(Closure $seal): MadeMachineKeys
    {
        $owner = MachineKeys::secretOwner();

        $journal = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_ED25519]);

        if ($journal === false || ! openssl_pkey_export($journal, $journalSecret)) {
            throw MachineRefused::keysNotMade();
        }

        $order = sodium_crypto_sign_keypair();
        $orderSecret = base64_encode(sodium_crypto_sign_secretkey($order));

        return new MadeMachineKeys(
            journalKeyReference: $seal($journalSecret, $owner),
            journalKeyDigest: self::digestOfPublicHalf($journal),
            orderKeyReference: $seal($orderSecret, $owner),
            orderKey: base64_encode(sodium_crypto_sign_publickey($order)),
        );
    }

    /**
     * New keys while the journal has none.
     *
     * @param  Closure(string, string): string  $seal
     * @return Option<MadeMachineKeys>
     */
    private function keysIfMissing(Closure $seal): Option
    {
        $isMissing = MachineKeys::query()->doesntExist();

        return Option::when($isMissing, fn (): MadeMachineKeys => $this->make($seal));
    }

    /**
     * The digest of the public half of the key.
     */
    private static function digestOfPublicHalf(\OpenSSLAsymmetricKey $key): string
    {
        $details = openssl_pkey_get_details($key);

        if ($details === false) {
            throw MachineRefused::keysNotMade();
        }

        return self::digestOf($details['ed25519']['pub_key']);
    }
}
