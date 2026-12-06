<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use JsonException;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Symfony\Component\Process\Process;

/**
 * The faults a check still allows, kept in a JSON file that may only shrink: what the checkout allows, what the last
 * commit allowed, and what was added since.
 */
final readonly class Baseline
{
    /**
     * @param  string  $path  the file's path from the project
     */
    public function __construct(private string $path) {}

    /**
     * @return array<array-key, mixed>
     *
     * @throws JsonException
     */
    public function remaining(): array
    {
        return self::decoded((string) file_get_contents(base_path($this->path)));
    }

    /**
     * What the last commit allowed; none when it holds no baseline yet.
     *
     * @return Option<array<array-key, mixed>>
     *
     * @throws JsonException
     */
    public function committed(): Option
    {
        $shown = new Process(['git', 'show', 'HEAD:'.$this->path], base_path());
        $shown->run();

        return $shown->isSuccessful() ? Some::create(self::decoded($shown->getOutput())) : None::create();
    }

    /**
     * Each entry the checkout allows more often than the given baseline did, with both counts.
     *
     * @param  array<array-key, mixed>  $before
     * @return list<string>
     *
     * @throws JsonException
     */
    public function addedSince(array $before): array
    {
        $limits = self::countsOf($before);
        $added = [];

        foreach (self::countsOf($this->remaining()) as $entry => $count) {
            $limit = $limits[$entry] ?? 0;

            if ($count > $limit) {
                $added[] = "{$entry} ({$count}, was {$limit})";
            }
        }

        return $added;
    }

    /**
     * How often each entry is allowed: a line of a list once, a counted entry its count, and an entry under another
     * as "outer: inner".
     *
     * @param  array<array-key, mixed>  $entries
     * @return array<string, int>
     */
    private static function countsOf(array $entries, string $outer = ''): array
    {
        $counts = [];

        foreach ($entries as $key => $value) {
            if (is_array($value)) {
                $counts += self::countsOf($value, "{$outer}{$key}: ");

                continue;
            }

            $entry = is_int($key) ? $outer.$value : $outer.$key;
            $counts[$entry] = is_int($key) ? 1 : (int) $value;
        }

        return $counts;
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws JsonException
     */
    private static function decoded(string $json): array
    {
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
