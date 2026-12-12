<?php

declare(strict_types=1);

namespace Domain\Rules\Commands\CreateRule;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Rules\Commands\RuleCommand;
use Domain\Rules\Data\CreateRuleData;

/**
 * Creates a rule with the next rule number.
 */
final readonly class CreateRuleCommand extends RuleCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateRuleData $data,
    ) {}
}
