<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseProjectGithubAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;

#[Handles(RefuseProjectGithubAccountCommand::class)]
final readonly class RefuseProjectGithubAccountHandler extends CommandHandler
{
    /**
     * The project's account, which stays, with why the other was refused.
     */
    public function handle(
        RefuseProjectGithubAccountCommand $command,
        IntegrationAccount $account,
    ): ProjectGithubAccount {
        $chosen = ProjectGithubAccount::query()->forProject($command->projectId)->sole();

        if ($chosen->isChoosing($command->choiceId)) {
            $chosen->refuse($account, $command->reason);
            $chosen->endChoice();
        }

        return $chosen;
    }
}
