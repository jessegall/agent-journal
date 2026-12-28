<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use Illuminate\Container\Attributes\Scoped;

/**
 * The kept messages that were sent and that the outbox still has to let go of, gathered over a batch of hooks.
 */
#[Scoped]
final class SentMessages
{
    /**
     * @var list<string>
     */
    private array $ids = [];

    /**
     * Notes that the messages with these ids were sent.
     *
     * @param  list<string>  $ids
     */
    public function add(array $ids): void
    {
        array_push($this->ids, ...$ids);
    }

    /**
     * Every id noted, which is not given a second time.
     *
     * @return list<string>
     */
    public function pullAll(): array
    {
        $ids = $this->ids;

        $this->ids = [];

        return $ids;
    }
}
