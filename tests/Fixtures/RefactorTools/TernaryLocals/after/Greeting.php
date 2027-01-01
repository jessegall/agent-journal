<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TernaryLocals;

use Generator;

/**
 * Greets a person, with its ternaries and yields from inside larger expressions and standing alone.
 */
final class Greeting
{
    /**
     * The greeting, with a ternary passed as an argument.
     */
    public function passed(bool $isFormal): string
    {
        $words = $isFormal ? 'Good day' : 'Hi';
        return $this->phrase($words);
    }

    /**
     * The greeting, with a ternary that starts a chain.
     */
    public function chained(bool $isFormal, Greeting $formal, Greeting $plain): string
    {
        $greeting = $isFormal ? $formal : $plain;
        return $greeting->phrase('Hello');
    }

    /**
     * The length of the greeting, with a ternary as an operand.
     */
    public function operand(bool $isFormal): int
    {
        return 2 + ($isFormal ? 8 : 2);
    }

    /**
     * The answers of the steps, with a yield from that starts a chain.
     *
     * @return Generator<int, string, mixed, string>
     */
    public function delegated(): Generator
    {
        $answer = yield from $this->steps();
        return strtoupper($answer);
    }

    /**
     * The greeting, with a ternary returned, assigned and yielded whole.
     *
     * @return Generator<int, string, mixed, string>
     */
    public function alone(bool $isFormal): Generator
    {
        $phrase = $isFormal ? 'Good day' : 'Hi';
        yield $isFormal ? 'formal' : 'plain';
        $answer = yield from $this->steps();

        return $isFormal ? $phrase : $answer;
    }

    /**
     * The phrase as it is said.
     */
    public function changing(): string
    {
        return $this->phrase($this->change(), $this->formal ? 'hello' : 'hi');
    }

    private function phrase(string $words): string
    {
        return $words;
    }

    /**
     * The steps of the greeting.
     *
     * @return Generator<int, string, mixed, string>
     */
    private function steps(): Generator
    {
        yield 'step';

        return 'done';
    }
}
