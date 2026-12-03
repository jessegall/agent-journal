<?php

declare(strict_types=1);

namespace App\Shell\Commands\InstallShippedReader;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Shell\Dtos\ShippedReader;
use App\Shell\Policies\ProcessAdministrationPolicy;

/**
 * The owner approves a reader Core ships into the selected project, walking its request from the stored samples to
 * the approval; a reader whose operation already has an approved rule is left alone.
 *
 * @extends Command<bool>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
final readonly class InstallShippedReaderCommand extends Command
{
    public function __construct(public ShippedReader $reader, public string $folder) {}
}
