<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\InstallShippedReader;

use App\Deprecated\Shell\Dtos\ShippedReader;
use App\Deprecated\Shell\ShellCommand;

/**
 * The owner approves a reader Core ships into the selected project, walking its request from the stored samples to
 * the approval; a reader whose operation already has an approved rule is left alone.
 *
 * @extends ShellCommand<bool>
 *
 * @deprecated
 */
final readonly class InstallShippedReaderCommand extends ShellCommand
{
    public function __construct(public ShippedReader $reader, public string $folder, public string $projectSelectionKey) {}
}
