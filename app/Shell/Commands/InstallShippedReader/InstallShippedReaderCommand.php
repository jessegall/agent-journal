<?php

declare(strict_types=1);

namespace App\Shell\Commands\InstallShippedReader;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Dtos\ShippedReader;
use App\Shell\ShellCommand;

/**
 * The owner approves a reader Core ships into the selected project, walking its request from the stored samples to
 * the approval; a reader whose operation already has an approved rule is left alone.
 *
 * @extends ShellCommand<bool>
 */
#[HandledBy(InstallShippedReaderHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class InstallShippedReaderCommand extends ShellCommand
{
    public function __construct(public ShippedReader $reader, public string $folder, public ProjectSelection $projects) {}
}
