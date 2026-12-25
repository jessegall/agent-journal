<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The script sends the sign-in of the machine, with the code as its bearer value.
 */
#[Scoped]
final class TunnelLineSignInRequest extends TunnelLineRequest
{
    /**
     * The key, and whose it is where the program keeps that.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:64'],
            'server' => ['nullable', 'string', 'max:253'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function code(): string
    {
        return (string) $this->bearerToken();
    }

    /**
     * The key of the service.
     */
    public function key(): string
    {
        return $this->string('key')->toString();
    }

    /**
     * Whose the key is and at which server; without what the program does not keep.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        return array_filter($this->safe(['username', 'server']), is_string(...));
    }
}
