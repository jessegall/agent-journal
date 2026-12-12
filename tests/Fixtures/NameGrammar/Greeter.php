<?php

declare(strict_types=1);

namespace Tests\Fixtures\NameGrammar;

/**
 * Greets a person, or the one beside them.
 */
final class Greeter
{
    /**
     * The greeting for the person.
     */
    public function greetingFor(string $person, string $other): string
    {
        $otherGreeting = "Hello {$other}";

        return "Hello {$person}, {$otherGreeting}";
    }
}
