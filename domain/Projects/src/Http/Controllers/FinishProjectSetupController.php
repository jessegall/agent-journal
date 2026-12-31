<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\SetupRegistry;
use Domain\Projects\Http\Requests\SetupFinishRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\NewChatRedirect;
use Illuminate\Http\RedirectResponse;

/**
 * Ends the setup on a new chat about the newest project, which completes it.
 */
final readonly class FinishProjectSetupController
{
    public function __construct(
        private CommandBus $commands,
        private SetupRegistry $setups,
        private NewChatRedirect $chats,
    ) {}

    /**
     * Completes the setup and opens a new chat, or home where there are no chats.
     */
    public function __invoke(SetupFinishRequest $request): RedirectResponse
    {
        foreach ($this->setups->find(SetupRegistry::WELCOME) as $welcome) {
            $this->complete($welcome);
        }

        $newest = Project::query()->newestNumberFirst()->option();

        return $this->chats->about($newest->map(static fn (Project $project): string => $project->id));
    }

    /**
     * Records the setup completed for the user.
     */
    private function complete(Setup $setup): void
    {
        $data = RecordSetupProgressData::new(SetupRunChange::Complete, $setup->stageCount());

        $this->commands->dispatch(new RecordSetupProgressCommand($setup->key, $data));
    }
}
