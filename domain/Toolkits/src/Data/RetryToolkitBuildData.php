<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A retry of a build: the version the page showed, which must still be the build's; an agent retries the build as it
 * is now and sends none.
 */
final class RetryToolkitBuildData extends CommandData
{
    /**
     * @param  Option<int>  $version
     */
    public function __construct(
        #[Min(1)]
        public readonly Option $version,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  int|Option<int>|null  $version
     * @return static
     */
    public static function new(int|Option|null $version = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Whether the retry was requested at another version than this one.
     */
    public function isStaleAt(int $version): bool
    {
        return $this->version->filterNot(static fn (int $shown): bool => $shown === $version)->isDefined();
    }
}
