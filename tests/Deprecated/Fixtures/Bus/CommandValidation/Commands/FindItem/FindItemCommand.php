<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\FindItem;

use App\Deprecated\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\Exists;

/**
 * A command with a rule that reads the database.
 *
 * @extends Command<mixed>
 */
final readonly class FindItemCommand extends Command
{
    public function __construct(
        #[Exists('items', 'id')]
        public int $itemId,
    ) {}
}
