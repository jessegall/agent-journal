<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AnswerOpenedRepositories;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;

/**
 * Ends what still asks for a repository that the chat opened in another way.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[InternalCommand]
final readonly class AnswerOpenedRepositoriesCommand extends IntegrationAccountCommand
{
    public function __construct(public string $inboxId) {}
}
