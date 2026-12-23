<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

/**
 * The answer a driver gives a shell command it moved to the background: the command goes on, it did not end.
 */
final readonly class BackgroundedResponse
{
    /**
     * The sentence a driver answers with when it moves a shell command to the background, on a line of its own and with
     * the id it gave the command. What a command prints may hold the same words.
     */
    private const string SENTENCE = '/^Command (?:did not complete\b.{0,80} and was moved to the background \(ID: \w+\)'
        .'|running in background with ID: \w+)\./m';

    /**
     * Whether the answer says the command went on in the background.
     */
    public static function isIn(string $response): bool
    {
        return preg_match(self::SENTENCE, $response) === 1;
    }
}
