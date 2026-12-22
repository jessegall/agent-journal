<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Contracts\Cache\Repository;

/**
 * Finds a kept shell segment of an actor by its text, for a test that does not know the segment's id.
 */
trait FindsShellSegments
{
    /**
     * The newest of the actor's kept segments that reads as the text, or starts with it, and still runs; none when no
     * such segment runs.
     *
     * @param  string  $actorId
     * @param  string  $text
     * @return Option<ShellSegmentTime>
     */
    private function runningSegmentOf(string $actorId, string $text): Option
    {
        $segments = $this->app->make(ShellSegmentCache::class);
        $ids = array_reverse($this->app->make(Repository::class)->get("shell-actor-segments:{$actorId}", []));

        foreach ($ids as $id) {
            $running = $segments->segment($id)->filter(
                fn (ShellSegmentTime $time): bool => $this->isRunningAs($time, $text),
            );

            foreach ($running as $time) {
                return new Some($time);
            }
        }

        return None::create();
    }

    /**
     * Whether the segment reads as the text, or starts with it, and started without stopping.
     */
    private function isRunningAs(ShellSegmentTime $time, string $text): bool
    {
        $isNamed = $time->text === $text || str_starts_with($time->text, "{$text} ");

        return $isNamed && $time->startedAt->isDefined() && $time->stoppedAt->isEmpty();
    }
}
