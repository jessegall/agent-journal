<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Profiles\Models\Profile;
use PhpOption\None;

/**
 * Finds the profile records whose name holds the words.
 */
final readonly class ProfileSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $profileRecords = Profile::query()->containingWords($words)->limit($limit)->get();

        return array_values($profileRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a profile.
     */
    private static function hitOf(Profile $profile): SearchHit
    {
        $address = route('profiles.show', $profile->id);
        $record = RecordReference::of($profile);

        return new SearchHit(
            $record,
            "#{$profile->number} {$profile->name}",
            None::create(),
            $address,
        );
    }
}
