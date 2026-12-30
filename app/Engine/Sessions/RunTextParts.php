<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Utils\Contracts\SharedValues;
use Closure;

/**
 * Keeps all that is known of the texts of a run as one value, so what changes together is read and written in one step.
 */
final class RunTextParts
{
    /**
     * How long the texts of a run are kept after the last change, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    /**
     * What is known of each run that is looked at or changed now, by the id of the run.
     *
     * @var array<string, array<array-key, mixed>>
     */
    private array $open = [];

    public function __construct(private readonly SharedValues $values) {}

    /**
     * One part of what is known of the run, such as the lengths of its texts.
     *
     * @template TPart
     *
     * @param  RunOrigin  $origin
     * @param  string  $part
     * @param  TPart  $default
     * @return TPart|mixed
     */
    public function part(RunOrigin $origin, string $part, mixed $default): mixed
    {
        $parts = $this->open[$origin->runId] ?? $this->keptFor($origin);

        return $parts[$part] ?? $default;
    }

    /**
     * Keeps the part of the run.
     */
    public function put(RunOrigin $origin, string $part, mixed $value): void
    {
        $this->change($origin, function () use ($origin, $part, $value): void {
            $this->open[$origin->runId][$part] = $value;
        });
    }

    /**
     * Lets go of the parts of the run.
     */
    public function forget(RunOrigin $origin, string ...$parts): void
    {
        $this->change($origin, function () use ($origin, $parts): void {
            $this->open[$origin->runId] = array_diff_key($this->open[$origin->runId], array_flip($parts));
        });
    }

    /**
     * Keeps everything the change puts as one step. It is made again when another changed the run meanwhile, so it does
     * nothing but read and put.
     *
     * @param  RunOrigin  $origin
     * @param  Closure(): void  $change
     */
    public function change(RunOrigin $origin, Closure $change): void
    {
        if (isset($this->open[$origin->runId])) {
            $change();

            return;
        }

        $changed = $this->changedParts(?, $origin, $change);

        $this->values->change(self::keyOf($origin), self::KEPT_SECONDS_LIMIT, $changed);
    }

    /**
     * What the look finds, with all that is known of the run read once.
     *
     * @template TFound
     *
     * @param  RunOrigin  $origin
     * @param  Closure(): TFound  $look
     * @return TFound
     */
    public function look(RunOrigin $origin, Closure $look): mixed
    {
        if (isset($this->open[$origin->runId])) {
            return $look();
        }

        return $this->during($origin, $this->keptFor($origin), $look);
    }

    /**
     * Runs the work with what is known of the run at hand.
     *
     * @template TDone
     *
     * @param  RunOrigin  $origin
     * @param  array<array-key, mixed>  $parts
     * @param  Closure(): TDone  $work
     * @return TDone
     */
    private function during(RunOrigin $origin, array $parts, Closure $work): mixed
    {
        $this->open[$origin->runId] = $parts;

        try {
            return $work();
        } finally {
            unset($this->open[$origin->runId]);
        }
    }

    /**
     * The parts kept for the run as the shared values hold them.
     *
     * @param  RunOrigin  $origin
     * @return array<array-key, mixed>
     */
    private function keptFor(RunOrigin $origin): array
    {
        return $this->values->read(self::keyOf($origin));
    }

    /**
     * The key everything of the run is kept under.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "run-texts:{$origin->runId}";
    }

    /**
     * The parts of the run after the change.
     *
     * @param  array<array-key, mixed>  $parts
     * @param  RunOrigin  $origin
     * @param  Closure(): void  $change
     * @return array<array-key, mixed>
     */
    private function changedParts(array $parts, RunOrigin $origin, Closure $change): array
    {
        return $this->during($origin, $parts, $this->partsAfter($origin, $change, ...));
    }

    /**
     * Makes the change and gives the parts of the run that are at hand after it.
     *
     * @param  RunOrigin  $origin
     * @param  Closure(): void  $change
     * @return array<array-key, mixed>
     */
    private function partsAfter(RunOrigin $origin, Closure $change): array
    {
        $change();

        return $this->open[$origin->runId];
    }
}
