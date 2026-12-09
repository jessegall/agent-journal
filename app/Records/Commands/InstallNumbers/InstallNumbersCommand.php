<?php

declare(strict_types=1);

namespace App\Records\Commands\InstallNumbers;

use App\Bus\Attributes\HandledBy;
use App\Records\RecordCommand;

/**
 * Creates the journal's global number group, once; running it again changes nothing.
 *
 * @extends RecordCommand<null>
 */
#[HandledBy(InstallNumbersHandler::class)]
final readonly class InstallNumbersCommand extends RecordCommand {}
