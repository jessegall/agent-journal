<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Http\Data\PageActionData;
use App\Http\Support\NetworkVisit;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Data\LinkedFolderData;
use Domain\Projects\Data\LocalChatStartData;
use Domain\Projects\Data\ProgramInstallerData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\TerminalChatReader;
use Illuminate\Http\Request;

/**
 * Reads the local folder setup and the chat its terminal opens.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class LocalChatStart
{
    public function __construct(
        private TerminalChatReader $terminalChats,
        private InboxesApi $inboxes,
        private NetworkVisit $visit,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * The command that links a new local folder for a new chat, and how far it is.
     */
    public function section(Request $request): LocalChatStartData
    {
        $query = [
            ...$request->query(),
            'connecting' => 1,
        ];

        return $this->sectionAt($request, route('chats.new', $query, absolute: false));
    }

    /**
     * The command that links a new local folder, and how far it is, on the page at the address.
     */
    public function sectionAt(Request $request, string $connectingHref): LocalChatStartData
    {
        $project = SetupProjectData::fromSession($request->session())->flatMap(self::projectOf(...));
        $command = $project->flatMap(static fn (Project $waiting): Option => $waiting->linkAndOpenCommand());
        $expiresAt = $command->flatMap(static fn (): Option => $project->get()->linkCodeExpiry());
        $renewal = $project->filter(self::hasEndedCommand(...))->map(self::renewalOf(...));

        $startedChatHref = $project->flatMap($this->startedChatHref(...));
        $linked = $project->filter(static fn (Project $waiting): bool => $waiting->isLinked())->map($this->linkedOf(...));

        return LocalChatStartData::from([
            'canConnect' => ! $this->visit->isFromNetwork(),
            'createHref' => route('setup.connect.local.store'),
            'connectingHref' => $connectingHref,
            'isConnecting' => $request->boolean('connecting'),
            'command' => $command,
            'expiresAt' => $expiresAt,
            'renewal' => $renewal,
            'startedChatHref' => $startedChatHref,
            'linked' => $linked,
        ]);
    }

    /**
     * The folder the command linked, named as its project, with the machine it is on.
     */
    private function linkedOf(Project $project): LinkedFolderData
    {
        $link = $project->findLink();
        $machine = $link->flatMap(static fn (ProjectLink $found): Option => $found->machine);

        $isWithoutProgram = $link->flatMap(static fn (ProjectLink $found): Option => $found->programs_missing_at)
            ->isDefined();

        $installers = $isWithoutProgram
            ? array_map(ProgramInstallerData::ofProvider(...), $this->providers->all())
            : [];

        $title = $isWithoutProgram
            ? __('projects.pages.setups.terminal.no_program_title')
            : __('projects.pages.setups.terminal.press_enter_title');

        return LinkedFolderData::from([
            'installers' => $installers,
            'title' => $title,
            'name' => $project->name,
            'line' => __('projects.pages.setups.terminal.on_machine_line', ['machine' => $machine->getOrElse('')]),
            'chatName' => __('projects.pages.setups.terminal.chat_name'),
            'chatLine' => __('projects.pages.setups.terminal.chat_line'),
        ]);
    }

    /**
     * The event groups after which a terminal may have opened a chat in the project; none while no project is being set up.
     *
     * @param  Request  $request
     * @return list<class-string>
     */
    public function reloadSignals(Request $request): array
    {
        if (SetupProjectData::fromSession($request->session())->isEmpty()) {
            return [];
        }

        return [LinkEvent::class, ProjectEvent::class, DriverRunStateEvent::class];
    }

    /**
     * The chat a terminal ran in since setup began, including an earlier chat the terminal continued.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private function startedChatHref(Project $project): Option
    {
        return $this->terminalChats->inboxIdOf($project)
            ->flatMap($this->inboxes->findById(...))
            ->map(static fn (InboxContract $inbox): string => route('chats.show', $inbox->id));
    }

    /**
     * The project the session keeps for this setup, while it exists.
     *
     *
     * @param  SetupProjectData  $kept
     * @return Option<Project>
     */
    private static function projectOf(SetupProjectData $kept): Option
    {
        return Project::findById($kept->projectId);
    }

    /**
     * Whether the project's command expired before its folder was linked.
     */
    private static function hasEndedCommand(Project $project): bool
    {
        return $project->linkAndOpenCommand()->isEmpty() && ! $project->isLinked();
    }

    /**
     * The action that gives the project a fresh command.
     */
    private static function renewalOf(Project $project): PageActionData
    {
        $address = route('projects.link', $project->id);

        return PageActionData::post(__('projects.pages.setups.local.new_command_label'), $address);
    }
}
