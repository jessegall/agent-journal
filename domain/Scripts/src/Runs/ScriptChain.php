<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Closure;
use Illuminate\Log\Context\Repository;

/**
 * How deep a chain of scripts that answer each other is, and which scripts are in it, kept in Laravel's Context so it
 * goes along with queued jobs. A message a person writes starts at depth zero.
 */
final readonly class ScriptChain
{
    /**
     * The depth at which no further block of a chain runs.
     */
    public const int LIMIT = 10;

    private const string DEPTH_KEY = 'scripts.chain.depth';

    private const string SCRIPTS_KEY = 'scripts.chain.scripts';

    private const string TOLD_KEY = 'scripts.chain.told';

    public function __construct(private Repository $context) {}

    /**
     * Whether the chain is as deep as a chain may go.
     */
    public function isAtLimit(): bool
    {
        return $this->depth() >= self::LIMIT;
    }

    /**
     * Notes that the script ran a block in the chain.
     */
    public function enter(string $scriptId): void
    {
        $scriptIds = $this->scriptIds();

        if (! in_array($scriptId, $scriptIds, true)) {
            $this->context->addHidden(self::SCRIPTS_KEY, [
                ...$scriptIds,
                $scriptId,
            ]);
        }
    }

    /**
     * The scripts that ran a block in the chain.
     *
     * @return list<string>
     */
    public function scriptIds(): array
    {
        return $this->context->getHidden(self::SCRIPTS_KEY, []);
    }

    /**
     * Whether the writers were told that the chain stopped; it notes them told from now on.
     */
    public function tellOnce(): bool
    {
        $wasTold = $this->context->getHidden(self::TOLD_KEY, false);

        $this->context->addHidden(self::TOLD_KEY, true);

        return ! $wasTold;
    }

    /**
     * Does the work one step deeper in the chain, and steps back after it.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function deeper(Closure $work): mixed
    {
        $depth = $this->depth();

        $this->context->addHidden(self::DEPTH_KEY, $depth + 1);

        try {
            return $work();
        } finally {
            $this->context->addHidden(self::DEPTH_KEY, $depth);
        }
    }

    /**
     * How many commands of scripts led to what runs now.
     */
    private function depth(): int
    {
        return $this->context->getHidden(self::DEPTH_KEY, 0);
    }
}
