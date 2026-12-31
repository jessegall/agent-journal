<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

/**
 * An account a session can be started with: its key and the name it shows.
 */
final readonly class AccountOption
{
    public function __construct(
        public string $key,
        public string $label,
    ) {}
}
