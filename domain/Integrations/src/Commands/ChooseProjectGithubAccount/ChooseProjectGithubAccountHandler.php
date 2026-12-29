<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseProjectGithubAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\ChooseAccountForProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Support\UserAccess;
use Generator;

#[Handles(ChooseProjectGithubAccountCommand::class)]
final readonly class ChooseProjectGithubAccountHandler extends CommandHandler
{
    public function __construct(private UserAccess $access) {}

    /**
     * The project's account as it is now, while a worker checks the chosen one; refused for one of somebody else.
     */
    public function handle(
        ChooseProjectGithubAccountCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): Generator {
        $chosen = ProjectGithubAccount::query()->forProject($command->projectId)->sole();

        $this->access->permitToChoose($actor, $account);

        $choiceId = $chosen->choose($account, $actor->actorId());

        yield new ChooseAccountForProject($account->id, $command->projectId, $actor->actorId(), $choiceId);

        return $chosen;
    }
}
