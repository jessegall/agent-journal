<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\MutableLabeledItem;

use App\Deprecated\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Data\MutableLabel;

/**
 * A command carrying a MutableLabel.
 *
 * @extends Command<int>
 */
final readonly class MutableLabelledItemCommand extends Command
{
    public function __construct(public MutableLabel $label) {}
}
