<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StandaloneAttributes;

/**
 * A card with attributes beside and above its values.
 */
final class Card
{
    #[\SensitiveParameter]
    public string $secret = '';

    #[\SensitiveParameter]
    public string $kept = '';

    public function __construct(
        #[\SensitiveParameter]
        public string $token,
        #[\SensitiveParameter]
        public string $other,
    ) {}
}
