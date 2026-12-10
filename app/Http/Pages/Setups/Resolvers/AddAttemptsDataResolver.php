<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Accounts\Data\SignInAttemptData;
use App\Accounts\Models\SignInAttempt;
use App\Http\Pages\PageDataResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * The sign-ins the add-account wizard follows: those under way and the ones that ended recently.
 *
 * @extends PageDataResolver<list<SignInAttemptData>>
 */
#[Scoped]
final class AddAttemptsDataResolver extends PageDataResolver
{
    /**
     * @param  SignInAttemptResolver<Collection<int, SignInAttempt>>  $attempts
     */
    public function __construct(
        #[Many]
        private readonly SignInAttemptResolver $attempts,
    ) {}

    /**
     * @return list<SignInAttemptData>
     */
    protected function resolveValue(): array
    {
        $attempts = $this->attempts->shownNow()->resolve()->all();

        return array_map(SignInAttemptData::fromAttempt(...), array_values($attempts));
    }
}
