<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\InstallNumbers;

use App\Deprecated\Records\RecordCommand;

/**
 * Creates the journal's global number group, once; running it again changes nothing.
 *
 * @extends RecordCommand<null>
 *
 * @deprecated
 */
final readonly class InstallNumbersCommand extends RecordCommand
{
}
