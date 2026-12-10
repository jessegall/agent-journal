<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

/**
 * What a program answered one prompt: the turn's final text and whether the turn completed.
 */
final readonly class SessionAnswer
{
    public function __construct(public string $text, public bool $isCompleted) {}
}
