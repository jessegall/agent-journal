<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Resolvers;

use App\Deprecated\Http\Home\HomeSourceList;
use App\Deprecated\Http\Pages\Home\Contracts\HomeSource;
use App\Deprecated\Http\Pages\Home\Contracts\HomeUnreadSource;
use App\Deprecated\Http\Pages\Home\Data\HomeUnreadData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The unread messages of the first source that holds messages, for the pill at Home's top right; none while nothing waits unread.
 *
 * @extends PageDataResolver<HomeUnreadData|Optional>
 */
#[Scoped]
final class HomeUnreadDataResolver extends PageDataResolver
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

    /**
     * @phpstan-assert-if-true HomeUnreadSource $source
     */
    private function isUnreadSource(HomeSource $source): bool
    {
        return $source instanceof HomeUnreadSource;
    }
}
