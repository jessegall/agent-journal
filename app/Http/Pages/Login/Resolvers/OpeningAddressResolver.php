<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Responses\Access\SignedInResponse;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;

/**
 * The address the journal opens on after signing in: the one the sign-in kept for this page, or the home page.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class OpeningAddressResolver extends PageDataResolver
{
    public function __construct(private readonly Session $session) {}

    protected function resolveValue(): string
    {
        $address = $this->session->get(SignedInResponse::ADDRESS_FLASH_KEY);

        if (! is_string($address)) {
            return route('home');
        }

        return $address;
    }
}
