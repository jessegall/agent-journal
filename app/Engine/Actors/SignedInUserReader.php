<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory;

/**
 * Reads which user acts in their own request, which a job, a tool of an agent and a console command never do.
 */
final readonly class SignedInUserReader
{
    public function __construct(private Factory $auth, private CurrentActor $current) {}

    /**
     * The actor id of the user signed in to this request, when the journal acts as them.
     *
     * @return Option<string>
     */
    public function actingId(): Option
    {
        $user = $this->auth->guard()->user();

        if (! $user instanceof User) {
            return new None();
        }

        $signedIn = $user->actorId();

        foreach ($this->current->acting() as $actor) {
            if ($actor->actorId() === $signedIn) {
                return new Some($signedIn);
            }
        }

        return new None();
    }
}
