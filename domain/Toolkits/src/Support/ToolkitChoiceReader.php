<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use App\Engine\Domains\DomainObjectResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use Domain\Toolkits\Contracts\ToolkitChoiceSource;
use Domain\Toolkits\Contracts\ToolkitChoiceSourceProvider;
use Domain\Toolkits\Contracts\ToolkitHolder;

/**
 * Reads what the running domains have chosen of the catalogue for their records.
 */
final readonly class ToolkitChoiceReader
{
    public function __construct(private DomainObjectResolver $objects) {}

    /**
     * How many records use each of the entries, by key.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function countsOf(array $keys): array
    {
        $counts = array_fill_keys($keys, 0);

        foreach ($this->sources() as $source) {
            foreach ($source->countsOf($keys) as $key => $count) {
                $counts[$key] += $count;
            }
        }

        return $counts;
    }

    /**
     * Whether any record uses the entry.
     */
    public function isInUse(string $key): bool
    {
        return $this->countsOf([$key])[$key] > 0;
    }

    /**
     * The names of the first records that use the entry, at most the limit.
     *
     * @param  string  $key
     * @param  int  $limit
     * @return list<string>
     */
    public function usersOf(string $key, int $limit): array
    {
        $names = [];

        foreach ($this->sources() as $source) {
            $names = [
                ...$names,
                ...$source->usersOf($key, $limit),
            ];
        }

        return array_slice($names, 0, $limit);
    }

    /**
     * Each record that uses the entry as a line of the entry's page.
     *
     * @param  string  $key
     * @return list<ReaderLineData>
     */
    public function linesOf(string $key): array
    {
        $lines = [];

        foreach ($this->holders() as $holder) {
            if ($holder->image()->holds($key)) {
                $lines[] = ReaderLineData::from([
                    'text' => $holder->name(),
                    'note' => $holder->image()->state()->label,
                    'href' => $holder->href(),
                ]);
            }
        }

        return $lines;
    }

    /**
     * Every record with an image of toolkits, by name.
     *
     * @return list<ToolkitHolder>
     */
    public function holders(): array
    {
        $holders = [];

        foreach ($this->sources() as $source) {
            $holders = [
                ...$holders,
                ...$source->holders(),
            ];
        }

        return $holders;
    }

    /**
     * The toolkits the actor's record has applied, from the first source that has them.
     *
     * @param  string  $actorId
     * @return Option<list<string>>
     */
    public function pinsOfActor(string $actorId): Option
    {
        foreach ($this->sources() as $source) {
            $pins = $source->pinsOfActor($actorId);

            if ($pins->isDefined()) {
                return $pins;
            }
        }

        return new None();
    }

    /**
     * The digests of the toolkits records have applied now.
     *
     * @return list<string>
     */
    public function appliedDigests(): array
    {
        $digests = [];

        foreach ($this->sources() as $source) {
            $digests = [
                ...$digests,
                ...$source->appliedDigests(),
            ];
        }

        return array_values(array_unique($digests));
    }

    /**
     * The sources the running domains give.
     *
     * @return list<ToolkitChoiceSource>
     */
    private function sources(): array
    {
        return $this->objects->objectsOf(ToolkitChoiceSourceProvider::class, self::sourcesOf(...));
    }

    /**
     * The source classes the domain gives.
     *
     * @param  ToolkitChoiceSourceProvider  $domain
     * @return list<class-string<ToolkitChoiceSource>>
     */
    private static function sourcesOf(ToolkitChoiceSourceProvider $domain): array
    {
        return $domain->toolkitChoiceSources();
    }
}
