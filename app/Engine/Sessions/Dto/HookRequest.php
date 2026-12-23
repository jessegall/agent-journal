<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

/**
 * One sending of a hook call: the name the hook script gives the call each time it sends it, and the digest of what it
 * sent.
 */
final readonly class HookRequest
{
    public function __construct(public string $key, public string $digest) {}

    /**
     * The sending of the text under the name.
     */
    public static function of(string $key, string $text): self
    {
        return new self($key, hash('sha256', $text));
    }
}
