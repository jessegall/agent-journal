<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReturnedCalls;

use Generator;

/**
 * Calls that stand another way than the rule asks.
 */
final readonly class Wrapped
{
    public function __construct(private Desk $desk) {}

    public function nested(string $actor, string $task, string $text): string
    {
        return $this->desk->send(new Letter(
            $actor,
            $task,
            $text,
        ));
    }

    public function yielded(string $actor, string $task): Generator
    {
        yield new Letter(
            $actor,
            $task,
        );

        $answer = yield $this->desk->send(
            new Letter($actor, $task, 'kept'),
        );

        return Letter::from(
            $answer,
            $this->desk->name($actor, $task),
            $task,
        );
    }

    public function halfWrapped(string $actorWithALongName, string $taskWithALongName, string $textWithALongName): string
    {
        return $this->desk->send(new Letter($actorWithALongName, $taskWithALongName,
            $textWithALongName, 'a text long enough to need more than one line',
        ));
    }

    public function many(string $a, string $b, string $c, string $d, string $e, string $f): Page
    {
        return new Page($a, $b, $c, $d, $e, $f);
    }
}
