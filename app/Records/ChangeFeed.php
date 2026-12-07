<?php

declare(strict_types=1);

namespace App\Records;

use App\Records\Contracts\ChangeFeed as ChangeFeedContract;
use App\Records\Contracts\ChangeSource;
use App\Records\Dtos\RecordChange;
use App\Records\Exceptions\ChangeSourceInvalid;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;

/**
 * Holds the class of each subject's change source, registered at boot, and builds each one in the request's own
 * container when asked, so no source keeps what it read past its request.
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
        $container = Container::getInstance();
        $changes = [];

        foreach ($this->sources as $source) {
            $changes = [
                ...$changes,
                ...$container->make($source)->changesBetween($from, $until),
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
