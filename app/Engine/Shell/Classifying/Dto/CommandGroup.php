<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A subcommand that has subcommands of its own and takes options before them, such as docker's compose.
 */
final class CommandGroup extends JournalDto
{
    /**
     * @param  string  $subcommand
     * @param  list<KnownOption>  $options
     */
    public function __construct(
        public readonly string $subcommand,
        #[DataCollectionOf(KnownOption::class)]
        public readonly array $options,
    ) {}
}
