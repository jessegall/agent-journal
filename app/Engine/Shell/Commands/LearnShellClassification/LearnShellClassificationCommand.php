<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\LearnShellClassification;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Resources\LearnedClassificationResource;

/**
 * Keeps the actions an agent gave for a segment the journal could not classify, for every segment of its shape.
 *
 * @extends Command<LearnedClassificationResource>
 */
final readonly class LearnShellClassificationCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public LearnShellClassificationData $data,
    ) {}
}
