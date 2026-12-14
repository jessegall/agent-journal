<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Data\ContinuationProofData;

/**
 * A terminal going on with a chat its owner allowed: the secret it requested with, the version it showed, and the digest of
 * the new token its program calls with.
 */
final class ReconnectTerminalChatRequest extends TerminalChatRequest
{
    /**
     * Each value is required; the secret and the token digest are 64 hexadecimal characters.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'secret' => [
                'required',
                'regex:/^[0-9a-f]{64}$/',
            ],
            'version' => [
                'required',
                'integer',
                'min:1',
            ],
            'token_digest' => [
                'required',
                'regex:/^[0-9a-f]{64}$/',
            ],
        ];
    }

    /**
     * What the terminal shows to be the one that was allowed.
     */
    public function proof(): ContinuationProofData
    {
        $secret = $this->string('secret')->value();

        return ContinuationProofData::from([
            'secretDigest' => hash('sha256', $secret),
            'version' => $this->integer('version'),
        ]);
    }

    /**
     * The digest of the token the new run is called with.
     */
    public function tokenHash(): string
    {
        return $this->string('token_digest')->value();
    }
}
