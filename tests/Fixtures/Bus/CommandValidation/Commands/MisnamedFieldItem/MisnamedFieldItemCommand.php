<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\MisnamedFieldItem;

use App\Deprecated\Bus\Command;

/**
 * A command with a rule naming a field it does not have.
 *
 * @extends Command<mixed>
 */
final readonly class MisnamedFieldItemCommand extends Command
{
    public function __construct(
        public string|null $title = null,
        public string|null $brief = null,
    ) {}
}
