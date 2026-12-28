<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Utils\Contracts\SharedValues;
use Closure;
use Illuminate\Container\Attributes\Singleton;
use Override;

/**
 * The shared values of a test, kept in its own memory. A value changed during a change has that change made again.
 */
#[Singleton]
final class ArraySharedValues implements SharedValues
{
    /**
     * @var array<string, array<array-key, mixed>>
     */
    private array $values = [];

    /**
     * How often a value was read or written, as each time is a request to Redis in the journal.
     */
    public int $requests = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $key): array
    {
        $this->requests++;

        return $this->values[$key] ?? [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function change(string $key, int $seconds, Closure $change): array
    {
        do {
            $before = $this->read($key);
            $value = $change($before);
        } while ($before !== ($this->values[$key] ?? []));

        if ($value !== $before) {
            $this->requests++;
            $this->values[$key] = $value;
        }

        return $value;
    }
}
