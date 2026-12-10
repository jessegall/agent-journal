<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Home\Resolvers\HomeNeedsDataResolver;

/**
 * Home's one sentence: a greeting for the time of day and how many items need the owner.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class HomeHeadlineDataResolver extends PageDataResolver
{
    private const array COUNT_PHRASES = [
        'Nothing',
        'One thing',
        'Two things',
        'Three things',
        'Four things',
        'Five things',
    ];

    public function __construct(private readonly HomeNeedsDataResolver $needs) {}

    protected function resolveValue(): string
    {
        $count = count($this->needs->resolve());
        $greeting = $this->greeting();

        if ($this->hasNoUnreadItems($count)) {
            return "{$greeting}. You're all caught up.";
        }

        $countPhrase = self::COUNT_PHRASES[$count];
        $verb = $count === 1 ? 'needs' : 'need';

        return "{$greeting}. {$countPhrase} {$verb} you.";
    }

    private function greeting(): string
    {
        $hour = CarbonImmutable::now()->hour;

        return match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
    }

    private function hasNoUnreadItems(int $count): bool
    {
        return $count === 0;
    }
}
