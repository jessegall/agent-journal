<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FilledOptions;

use PhpOption\None;
use PhpOption\Some;

/**
 * Builds the greetings it sends.
 */
final class Mailer
{
    /**
     * A greeting from Ada, signed.
     */
    public function signed(): Greeting
    {
        return new Greeting('Hello', new Some('Ada'), Some::create('Ada L.'));
    }

    /**
     * A greeting from Ada, not signed.
     */
    public function unsigned(): Greeting
    {
        return new Greeting('Hi', Some::create('Ada'), None::create());
    }

    /**
     * Who the greeting is from.
     */
    public function senderOf(Greeting $greeting): string
    {
        return $greeting->sender->get();
    }
}
