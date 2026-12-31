<?php

declare(strict_types=1);

namespace App\Http\Controllers\Passwords;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Passwords\ConfirmedRequestResponse;
use App\Http\Passwords\KeptRequestCache;
use App\Http\Requests\ConfirmPasswordRequest;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;

/**
 * Takes the password for a request that waits for it.
 */
final readonly class ConfirmPasswordController
{
    public function __construct(private KeptRequestCache $kept, private CurrentActor $current) {}

    /**
     * Hands the request on to run once the password was right; one that is not there for this user is too old.
     */
    public function __invoke(ConfirmPasswordRequest $request): ConfirmedRequestResponse
    {
        $user = User::ofActor($this->current->actor());

        $kept = $request->takeFrom($this->kept, $user)
            ->getOrThrow(new GoneHttpException(__('core.passwords.too_old')));

        return new ConfirmedRequestResponse($kept);
    }
}
