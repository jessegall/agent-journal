<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Finds the profile records whose name holds the words.
 */
final readonly class ProfileSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Profile::query()->offered()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a profile.
     */
    private static function hitOf(Profile $profile): SearchHit
    {
        return SearchHit::of($profile, 'profiles.show', "#{$profile->number} {$profile->name}");
    }
}
