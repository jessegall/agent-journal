<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FilledOptions;

use PhpOption\Option;

/**
 * A greeting with a sender every call gives and a signature only some calls give.
 */
final readonly class Greeting
{
    /**
     * @param  string  $sender
     * @param  Option<string>  $signature
     */
    public function __construct(public string $text, public string $sender, public Option $signature) {}

    /**
     * The sender's name.
     */
    public function senderName(): string
    {
        return $this->sender;
    }

    /**
     * The signature, or none.
     */
    public function signatureLine(): string
    {
        return $this->signature->getOrElse('');
    }
}
