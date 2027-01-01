<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RegisterTerminalSession;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Chat\Contracts\ChatApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dto\InTerminal;
use Domain\Terminals\Dto\TerminalRegistration;
use Domain\Terminals\Exceptions\TerminalAccountRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAccounts;
use LogicException;

#[Handles(RegisterTerminalSessionCommand::class)]
final readonly class RegisterTerminalSessionHandler extends CommandHandler
{
    public function __construct(
        private ChatApi $chats,
        private LocalAccounts $localAccounts,
        private AccountsApi $accounts,
        private DriverRunStore $runs,
        private ProjectsApi $projects,
    ) {}

    /**
     * The run of the terminal: of the chat its start code made before, or of a new chat about the project, which Chat
     * creates as every chat, with its agent in the terminal. Of two at once the second gets the run of the first.
     */
    public function handle(RegisterTerminalSessionCommand $command, ProjectContract $project): DriverRunContract
    {
        $registration = TerminalRegistration::ofStart($command);

        $runId = TerminalChat::query()
            ->withStartCode($command->chat->startCode)
            ->option()
            ->map(static fn (TerminalChat $chat): string => $chat->runIdFor($registration))
            ->getOrCall(fn (): string => $this->startChat($command, $project, $registration));

        return $this->runs->findOrFailById($runId);
    }

    /**
     * Creates the chat in the terminal, and gives the run its agent reports to.
     */
    private function startChat(
        RegisterTerminalSessionCommand $command,
        ProjectContract $project,
        TerminalRegistration $registration,
    ): string {
        $subject = RecordReference::to(Project::class, $project->id);

        $place = new InTerminal(
            $project,
            $command->chat,
            $command->tokenHash,
            $registration,
            $command->executionHost,
            $command->linkedFolder,
            $command->machineMark,
            $command->machineName,
        );

        $conversation = $this->chats->createChat(
            $this->accountIdOf($command),
            $command->data->name,
            $command->data->model,
            $command->data->effort,
            subject: new Some($subject),
            place: new Some($place),
        );

        $this->noteLinkMachine($command, $project);

        return $conversation->runId->getOrThrow(new LogicException('The agent of a terminal has no run.'));
    }

    /**
     * Notes on the project's link which machine the terminal is on, when both are known.
     */
    private function noteLinkMachine(RegisterTerminalSessionCommand $command, ProjectContract $project): void
    {
        foreach ($command->linkedFolder as $folder) {
            foreach ($command->machineMark as $mark) {
                $this->projects->noteLinkMachine(
                    $project->id,
                    $folder,
                    $command->authenticatedActorId,
                    $mark,
                    $command->machineName,
                );
            }
        }
    }

    /**
     * The id of the account the driver runs on: the one chosen, when the user may use it and it signs in on their
     * machine, or else their local one, which every user of the driver in a terminal has.
     */
    private function accountIdOf(RegisterTerminalSessionCommand $command): string
    {
        $localId = $this->localAccounts->idFor($command->authenticatedActorId, $command->provider);

        foreach ($command->accountId as $accountId) {
            $chosen = $this->usableAccount($command, $accountId);
            $driver = $command->provider->terminalDriver();

            if ($driver::driverOn($chosen)->isDefined()) {
                return $chosen->id;
            }
        }

        return $localId;
    }

    /**
     * The account of the id when the user may run the driver on it: their own account of the driver, or one the
     * journal holds for it; refused otherwise.
     */
    private function usableAccount(RegisterTerminalSessionCommand $command, string $id): AccountContract
    {
        $filters = AccountFilters::usableBy($command->authenticatedActorId, $command->provider)->only($id);

        return $this->accounts->findFirst($filters)
            ->getOrThrow(TerminalAccountRefused::notUsable());
    }
}
