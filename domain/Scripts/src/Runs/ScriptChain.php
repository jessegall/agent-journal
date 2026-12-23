<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Data\CauseData;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Log\Context\Repository;
use Illuminate\Validation\ValidationException;
use Psr\Log\LoggerInterface;

/**
 * How deep a chain of scripts that answer each other is, and which scripts are in it, kept in Laravel's Context so it
 * goes along with queued jobs. A message a user writes starts at depth zero.
 */
final readonly class ScriptChain
{
    /**
     * The depth at which no further block of a chain runs.
     */
    public const int LIMIT = 10;

    /**
     * The depth key.
     */
    private const string DEPTH_KEY = 'scripts.chain.depth';

    /**
     * The scripts key.
     */
    private const string SCRIPTS_KEY = 'scripts.chain.scripts';

    /**
     * The notified key.
     */
    private const string NOTIFIED_KEY = 'scripts.chain.notified';

    public function __construct(
        private Repository $context,
        private LoggerInterface $log,
        private CauseChain $causes,
    ) {}

    /**
     * Whether the chain is as deep as a chain may go, also with the automations that led to it.
     */
    public function isAtLimit(): bool
    {
        $isCauseAtLimit = $this->causes->current()->filter(static fn (CauseData $cause): bool => $cause->isAtLimit());

        return $this->depth() >= self::LIMIT || $isCauseAtLimit->isDefined();
    }

    /**
     * Has the chain go on from what led to it, when an automation did.
     *
     * @param  Option<CauseData>  $found
     */
    public function followCause(Option $found = new None()): void
    {
        foreach ($found as $cause) {
            $this->causes->follow($cause);
        }
    }

    /**
     * Notes that the script ran a block in the chain.
     */
    public function enter(string $scriptId): void
    {
        $scriptIds = $this->scriptIds();

        if (! in_array($scriptId, $scriptIds, true)) {
            $this->context->addHidden(self::SCRIPTS_KEY, [...$scriptIds, $scriptId]);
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
     * Whether this is the first notice that the chain stopped; it notes the notice from now on.
     */
    public function isFirstNotice(): bool
    {
        $wasNotified = $this->context->getHidden(self::NOTIFIED_KEY, false);

        $this->context->addHidden(self::NOTIFIED_KEY, true);

        return ! $wasNotified;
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
            return $this->causes->deeper($work);
        } finally {
            $this->context->addHidden(self::DEPTH_KEY, $depth);
        }
    }

    /**
     * Does what a script sends out one step deeper in the chain; a refusal of the journal is written to the log.
     *
     * @param  string  $name  what is done, for the log
     * @param  Closure(): void  $work
     */
    public function attempt(string $name, Closure $work): void
    {
        try {
            $this->deeper($work);
        } catch (DomainRefusal|ValidationException|ModelNotFoundException $refusal) {
            $this->log->info('What a script sent was refused', [
                'name' => $name,
                'reason' => $refusal->getMessage(),
            ]);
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
