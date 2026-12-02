<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Models\SignInAttempt;
use Illuminate\Http\JsonResponse;

/**
 * The owner's no-store read of a running sign-in's challenge: the address and code answer this request only, are
 * never part of a page, a saved prop or an event, and are gone once the sign-in ends.
 */
final readonly class SignInChallengeController
{
    public function __invoke(string $attempt): JsonResponse
    {
        $running = SignInAttempt::query()->whereKey($attempt)->first();
        $isShown = $running !== null && $running->isLive();

        return new JsonResponse(
            ['address' => $isShown ? $running->address : null, 'code' => $isShown ? $running->code : null],
            headers: ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'],
        );
    }
}
