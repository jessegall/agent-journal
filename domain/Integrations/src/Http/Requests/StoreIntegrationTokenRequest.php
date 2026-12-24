<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The token pasted on a service's token page, with the fingerprint of the reads the page showed.
 */
#[Scoped]
final class StoreIntegrationTokenRequest extends IntegrationTokenRequest
{
    /**
     * The token is one printable word.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'max:255', 'regex:/\A[!-~]+\z/']];
    }

    /**
     * What the user filled in as the key of the service.
     */
    public function token(): string
    {
        return $this->string('token')->toString();
    }

    /**
     * The fingerprint of the reads the page showed, as the address signed it.
     */
    public function approval(): string
    {
        return $this->string('approval')->toString();
    }
}
