<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The owner deletes an agent from its page: it is retired and marked deleted, and its record and history stay.
 *
 * @deprecated
 */
final readonly class DeleteAgentController
{
    public const string DELETED = 'Agent deleted. Its history stays.';

    #[DispatchesCommand(DeleteAgentCommand::class)]
    public function __invoke(string $agent, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new DeleteAgentCommand($agent));
        $list = route(AgentsPageLayout::ROUTE, [], false);

        return $responses->toWithNotice($list, self::DELETED);
    }
}
