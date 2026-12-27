<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A terminal that no longer waits to go on with a chat, with the secret it requested with.
 */
#[Scoped]
final class WithdrawTerminalChatContinuationRequest extends TerminalChatRequest
{
    /**
     * The secret is required: 64 hexadecimal characters.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['secret' => ['required', 'regex:/^[0-9a-f]{64}$/']];
    }

    /**
     * The digest of the secret, as the chat keeps it.
     */
    public function secretDigest(): string
    {
        $secret = $this->string('secret')->value();

        return hash('sha256', $secret);
    }
}
