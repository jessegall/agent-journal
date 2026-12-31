<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * One pass over the dispatchers: each gets one signal at most, and the next pass starts after the first served.
 */
final class Round
{
    /**
     * A round number no publication has, for a pass that has served nothing yet.
     */
    private const int NOTHING_SERVED = -1;

    /**
     * The key after which this pass starts; the empty start of the alphabet before the first pass.
     */
    public private(set) string $after = '-';

    /**
     * @var Option<int>
     */
    private Option $number;

    /**
     * @var Option<string>
     */
    private Option $first;

    public function __construct()
    {
        $this->number = new None();
        $this->first = new None();
    }

    /**
     * The number that marks what this pass served.
     */
    public function served(): int
    {
        return $this->number->getOrElse(self::NOTHING_SERVED);
    }

    /**
     * The number to mark a publication with: the one of the pass's first.
     */
    public function numberFor(DispatchPage $page): int
    {
        return $this->number->getOrElse($page->round);
    }

    /**
     * Keeps the pass going while the read was full, and starts the next one after the key served first.
     */
    public function advance(DispatchPage $page): void
    {
        foreach (array_slice($page->ready, 0, 1) as $work) {
            $this->first = new Some($this->first->getOrElse($work->key));
            $this->number = new Some($this->numberFor($page));
        }

        if ($page->isFull()) {
            return;
        }

        $this->after = $this->first->getOrElse($this->after);
        $this->number = new None();
        $this->first = new None();
    }
}
