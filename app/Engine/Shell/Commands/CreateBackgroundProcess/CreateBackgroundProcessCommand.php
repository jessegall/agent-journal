<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateBackgroundProcess;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Starts a process in the acting agent's container that keeps running while the agent goes on.
 *
 * @extends Command<ProcessResource>
 */
#[SerializedBy(Process::class)]
final readonly class CreateBackgroundProcessCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  CreateBackgroundProcessData  $data
     * @param  Option<array<string, mixed>>  $requestMeta  what the tool request behind the command says about itself
     */
    public function __construct(public CreateBackgroundProcessData $data, public Option $requestMeta = new None()) {}
}
