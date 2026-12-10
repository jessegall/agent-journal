<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\BrokenFindItem;

use App\Deprecated\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\Exists;

/**
 * A command with a rule that reads the database and whose constructor throws when built, since it names no table:
 * its refusal shows the rule was refused by name before it was ever built.
 *
 * @extends Command<mixed>
 */
final readonly class BrokenFindItemCommand extends Command
{
    public function __construct(
        #[Exists]
        public int $itemId,
    ) {}
}
