<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReturnedCalls;

/**
 * Calls that stand as the rule asks.
 */
final readonly class Kept
{
    public function __construct(private Desk $desk) {}

    public function short(string $actor, string $task): string
    {
        return $this->desk->send(new Letter($actor, $task, 'text'));
    }

    public function tooWide(string $actorWithALongName, string $taskWithALongName, string $textWithALongName): string
    {
        return $this->desk->send(new Letter(
            $actorWithALongName,
            $taskWithALongName,
            $textWithALongName,
            'a text long enough for more',
        ));
    }

    public function many(string $a, string $b, string $c, string $d, string $e, string $f): Page
    {
        return new Page(
            $a,
            $b,
            $c,
            $d,
            $e,
            $f,
        );
    }

    public function chain(string $actor): string
    {
        return $this->desk
            ->name($actor)
            ->trim();
    }

    public function withArray(string $actor): Letter
    {
        return Letter::from([
            'actor' => $actor,
            'task' => 'one',
        ]);
    }

    public function withClosure(string $actor): string
    {
        return $this->desk->send(function () use ($actor): string {
            return $actor;
        });
    }

    public function withComment(string $actor): string
    {
        return $this->desk->send(
            // Only the actor is known here.
            $actor,
        );
    }
}
