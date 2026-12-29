<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Data\ChainData;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Log\Context\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * What led to the work that is done now, kept in Laravel's Context so it goes along with the jobs that work queues. What
 * a person does has no cause.
 */
#[Scoped]
final readonly class CauseChain
{
    /**
     * The key of the cause.
     */
    private const string KEY = 'causal_chain';

    public function __construct(private Repository $context) {}

    /**
     * What led to the work; none for what a person does.
     *
     * @return Option<ChainData>
     */
    public function current(): Option
    {
        return Option::fromValue($this->context->getHidden(self::KEY));
    }

    /**
     * Has everything this request or job does from now on follow from the cause.
     */
    public function follow(ChainData $cause): void
    {
        $this->context->addHidden(self::KEY, $cause);
    }

    /**
     * Does work that follows from the cause, and goes on with the cause there was after it.
     *
     * @template TResult
     *
     * @param  ChainData  $cause
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(ChainData $cause, Closure $work): mixed
    {
        $before = $this->current();

        $this->follow($cause);

        try {
            return $work();
        } finally {
            $this->context->forgetHidden(self::KEY);

            foreach ($before as $earlier) {
                $this->follow($earlier);
            }
        }
    }

    /**
     * Does the work one step deeper in the chain; work without a cause starts none.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function deeper(Closure $work): mixed
    {
        foreach ($this->current() as $cause) {
            return $this->during($cause->deeper(), $work);
        }

        return $work();
    }
}
