<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Support\Str;

/**
 * Runs an attempt of Git work in a container of its own, such as a clone or a push. A container a crash left behind is
 * read before the work is tried again.
 */
final readonly class GitAttemptRunner
{
    /**
     * The length of the one-time token a container requests its login with.
     */
    private const int TOKEN_LENGTH = 48;

    public function __construct(private RepositoryCopier $git) {}

    /**
     * The exit code of the last attempt when Docker still holds its container, else of a new one, whose container is
     * removed once it ended.
     *
     * @param  Closure(string): string  $start  starts a container that logs in with the one-time token, and gives its id
     * @param  Option<string>  $lastContainerName  none before the first attempt
     * @return int
     */
    public function run(Closure $start, Option $lastContainerName = new None()): int
    {
        foreach ($lastContainerName->flatMap($this->git->findAttempt(...)) as $containerId) {
            return $this->git->resultOf($containerId);
        }

        return $this->git->resultOf($start(Str::random(self::TOKEN_LENGTH)));
    }
}
