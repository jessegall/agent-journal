<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Records\Contracts\ChangeFeed as ChangeFeedContract;
use App\Deprecated\Records\Contracts\ChangeSource;
use App\Deprecated\Records\Dtos\RecordChange;
use App\Deprecated\Records\Dtos\Support\ChangeWindow;
use App\Deprecated\Records\Exceptions\ChangeSourceInvalid;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;

/**
 * Holds the class of each subject's change source, registered at boot, and builds each one in the request's own
 * container when asked, so no source keeps what it read past its request.
 *
 * @deprecated
 */
final class ChangeFeed implements ChangeFeedContract
{
    /**
     * @var list<class-string<ChangeSource>>
     */
    private array $sources = [];

    public function register(string $source): void
    {
        if ($this->hasExpectedSource($source)) {
            throw ChangeSourceInvalid::repeated($source);
        }

        $this->sources[] = $source;
    }

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $context = ResolverContext::of(['window' => new ChangeWindow($from, $until)]);
        $changes = [];

        foreach ($this->sources as $source) {
            $changes = [
                ...$changes,
                ...ResolverFactory::build($source, $context)->changesBetween($from, $until),
            ];
        }

        usort($changes, self::newestFirst(...));

        return $changes;
    }

    private static function newestFirst(RecordChange $first, RecordChange $second): int
    {
        return $second->at <=> $first->at;
    }

    private function hasExpectedSource(string $source): bool
    {
        return in_array($source, $this->sources, true);
    }
}
