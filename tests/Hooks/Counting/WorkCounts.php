<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

/**
 * Adds up what a program of the journal does while a recording plays: how much of each kind, of what, and what one
 * request, job or command took of it.
 */
final class WorkCounts
{
    /**
     * Where the counts of all programs stand in Redis, each under its field.
     */
    public const string KEY = 'play:work';

    /**
     * What stands between the group, the name and the kind in a field.
     */
    public const string SEPARATOR = "\t";

    /**
     * The group with how much there was of each kind.
     */
    public const string TOTALS = 'totals';

    /**
     * The group with what one request, job or command took of each kind.
     */
    public const string COSTS = 'costs';

    /**
     * How often there was one, among what it took.
     */
    public const string TIMES = 'times';

    /**
     * What an id, a number or a random word looks like, which has no place in a name.
     */
    private const string ID = '/[0-9a-zA-Z]{26,}|\b\d+\b/';

    private const int LONGEST_NAME = 120;

    /**
     * What was counted since it was last taken, by its field.
     *
     * @var array<string, int>
     */
    private array $counts = [];

    /**
     * How much there was of each kind since the program began.
     *
     * @var array<string, int>
     */
    private array $done = [];

    /**
     * What was done when each request, job and command that goes on began, the outermost first.
     *
     * @var list<array<string, int>>
     */
    private array $begun = [];

    /**
     * The name without what differs each time.
     */
    public static function nameOf(string $text): string
    {
        return substr((string) preg_replace(self::ID, '#', $text), 0, self::LONGEST_NAME);
    }

    /**
     * What a statement does and on which table, or how it begins when it names none.
     *
     * @return array{string, string}
     */
    public static function partsOf(string $sql): array
    {
        preg_match('/^\s*\(?(?|(update)|(select|insert|delete)\b.*?(?:from|into))\s+"?(\w+)/is', $sql, $found);

        return [
            strtolower($found[1] ?? 'other'),
            $found[2] ?? substr((string) preg_replace('/\s+/', ' ', trim($sql)), 0, 40),
        ];
    }

    /**
     * Counts more of a kind, and of what it was.
     */
    public function count(string $kind, string $name, int $count = 1): void
    {
        $this->done[$kind] = ($this->done[$kind] ?? 0) + $count;

        $this->add([self::TOTALS, $kind], $count);
        $this->add([$kind, $name], $count);
    }

    /**
     * Counts what is in the totals already once more in another group.
     */
    public function sort(string $group, string $name, int $count = 1): void
    {
        $this->add([$group, $name], $count);
    }

    /**
     * Starts to add up what a request, job or command takes.
     */
    public function begin(): void
    {
        $this->begun[] = $this->done;
    }

    /**
     * Counts one more of its name with all it took, what it had others do included.
     */
    public function finish(string $name): void
    {
        $before = array_pop($this->begun) ?? $this->done;

        $this->add([self::COSTS, $name, self::TIMES], 1);

        foreach ($this->done as $kind => $count) {
            $this->add([self::COSTS, $name, $kind], $count - ($before[$kind] ?? 0));
        }
    }

    /**
     * Counts what a number of one name took that was counted elsewhere, such as in the container of an agent.
     */
    public function addCosts(string $name, int $times, string $kind, int $count): void
    {
        $this->add([self::COSTS, $name, self::TIMES], $times);
        $this->add([self::COSTS, $name, $kind], $count);
    }

    /**
     * Whether a request, job or command goes on.
     */
    public function isInside(): bool
    {
        return $this->begun !== [];
    }

    /**
     * Forgets what goes on, such as a request that was cut off.
     */
    public function beginAnew(): void
    {
        $this->begun = [];
    }

    /**
     * What was counted since the last time, by its field.
     *
     * @return array<string, int>
     */
    public function take(): array
    {
        $counts = $this->counts;

        $this->counts = [];

        return $counts;
    }

    /**
     * @param  list<string>  $field
     */
    private function add(array $field, int $count): void
    {
        if ($count === 0) {
            return;
        }

        $name = implode(self::SEPARATOR, $field);

        $this->counts[$name] = ($this->counts[$name] ?? 0) + $count;
    }
}
