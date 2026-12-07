<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Resolvers;

use App\Http\Home\HomeSourceList;
use App\Http\Pages\Home\Contracts\HomeUnreadSource;
use App\Http\Pages\Home\Data\HomeUnreadData;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The unread messages of the first source that holds messages, for the pill at Home's top right; none while nothing waits unread.
 *
 * @extends PageDataResolver<HomeUnreadData|Optional>
 */
#[Scoped]
final class HomeUnreadResolver extends PageDataResolver
{
    public function __construct(private readonly HomeSourceList $sources) {}

    protected function resolveValue(): HomeUnreadData|Optional
    {
        foreach ($this->sources->all() as $source) {
            if ($this->isUnreadSource($source)) {
                return $source->unread();
            }
        }

        return Optional::create();
    }

    /** @phpstan-assert-if-true \App\Http\Pages\Home\Contracts\HomeUnreadSource $source */
    private function isUnreadSource(\App\Http\Pages\Home\Contracts\HomeSource $source): bool
    {
        return $source instanceof HomeUnreadSource;
    }
}
