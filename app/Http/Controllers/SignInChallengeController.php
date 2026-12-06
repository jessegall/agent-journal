<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Models\SignInAttempt;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Http\JsonResponse;

/**
 * The owner's no-store read of a running sign-in's challenge: the address and code answer this request only, are
 * never part of a page, a saved prop or an event, and are gone once the sign-in ends.
 */
final readonly class SignInChallengeController
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SignInAttemptResolver $attempt,

    ) {}

    public function __invoke(string $attempt): JsonResponse
    {
        $found = $this->attempt->option($attempt)->resolve();
        $live = $found->filter(static fn (SignInAttempt $running) => $running->isLive());
        $address = $live->map(static fn (SignInAttempt $running) => $running->address)->getOrElse(null);
        $code = $live->map(static fn (SignInAttempt $running) => $running->code)->getOrElse(null);

        return new JsonResponse(
            ['address' => $address, 'code' => $code],
            headers: ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'],
        );
    }
}
