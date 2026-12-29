<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Data\JournalData;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Machines\Dto\SignedText;
use Domain\Machines\Enums\SignedRequest;
use Domain\Machines\Models\MachineKeys;

/**
 * Signs what the journal asks of a machine. The text is made here once, kept, and sent as it is kept.
 */
final readonly class OrderKey
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * The values as one line of JSON, signed after the word of the request.
     */
    public function sign(SignedRequest $request, JournalData $values): SignedText
    {
        $text = json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = sodium_crypto_sign_detached("{$request->value}\n{$text}", $this->secretHalf());

        return new SignedText($text, base64_encode($signature));
    }

    /**
     * The 64 bytes of the secret half, opened for the moment they sign.
     *
     * @return non-empty-string
     */
    private function secretHalf(): string
    {
        $keys = MachineKeys::query()->findOrFail(MachineKeys::ONLY_ID);
        $sealed = $this->secrets->open($keys->order_key_reference, MachineKeys::secretOwner());

        $secret = (string) base64_decode($sealed, true);

        if (strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw SecretUnreadable::refused();
        }

        return $secret;
    }
}
