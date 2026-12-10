<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The spellings one program family declares beside its own name, such as php8.3 for php or phpunit.phar for phpunit.
 * Only a declared spelling maps to the family; nothing is guessed from digits, extensions or hyphens.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProgramSpelling extends Data
{
    /**
     * @param  list<string>  $spellings
     */
    public function __construct(public readonly string $family, public readonly array $spellings = []) {}

    /**
     * PHP under each versioned name a system installs it as.
     */
    public static function php(): self
    {
        return new self('php', ['php8.1', 'php8.2', 'php8.3', 'php8.4', 'php8.5', 'php8.6']);
    }

    public function names(string $name): bool
    {
        return $name === $this->family || in_array($name, $this->spellings, true);
    }
}
