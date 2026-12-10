<?php

declare(strict_types=1);

namespace App\Records\Commands\InstallNumbers;

use App\Records\RecordCommand;

/**
 * Creates the journal's global number group, once; running it again changes nothing.
 *
 * @extends RecordCommand<null>
 */
final readonly class InstallNumbersCommand extends RecordCommand
{
}
