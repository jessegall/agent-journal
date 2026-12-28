<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Support\NetworkVisit;
use Carbon\CarbonImmutable;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Data\LocalChatStartData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Models\Project;
use Illuminate\Http\Request;

/**
 * Reads the local folder setup and the chat its terminal opens.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class LocalChatStart
{
    public function __construct(
        private LinkReader $links,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private NetworkVisit $visit,
    ) {}

    /**
     * The choice for a new local folder and the current connection status.
     */
    public function section(Request $request): LocalChatStartData
    {
        $project = SetupProjectData::fromSession($request->session())->flatMap(self::projectOf(...));
        $command = $project->flatMap(static fn (Project $waiting): Option => $waiting->linkAndOpenCommand());
        $expiresAt = $command->flatMap(static fn (): Option => $project->get()->linkCodeExpiry());
        $renewal = $project->filter(self::hasEndedCommand(...))->map(self::renewalOf(...));

        $query = [
            ...$request->query(),
            'connecting' => 1,
        ];

        $connectingHref = route('chats.new', $query, absolute: false);

        return LocalChatStartData::from([
            'option' => Option::when(! $this->visit->isFromNetwork(), self::option(...)),
            'createHref' => route('setup.connect.local.store'),
            'connectingHref' => $connectingHref,
            'isConnecting' => $request->boolean('connecting'),
            'command' => $command,
            'expiresAt' => $expiresAt,
            'renewal' => $renewal,
            'cancelHref' => route('setup.connect.local.destroy'),
            'startedChatHref' => $project->flatMap($this->startedChatHref(...)),
        ]);
    }

    /**
     * The item that starts a chat in a folder on the user's machine.
     */
    private static function option(): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => 'local-start',
            'label' => __('projects.choices.local_start_label'),
            'note' => __('projects.choices.local_start_line'),
            'icon' => Icon::Laptop,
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

        return [LinkEvent::class, DriverRunStateEvent::class];
    }

    /**
     * The chat a terminal ran in since setup began, including an earlier chat the terminal continued.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private function startedChatHref(Project $project): Option
    {
        $record = RecordReference::of($project->holdingProject());
        $since = CarbonImmutable::createFromTimestamp($project->created_at->getTimestamp());
        $inboxIds = $this->links->idsWithSubject($record, Inbox::class);
        $subjects = array_map(InboxSubject::of(...), $inboxIds);

        return $this->runs->findFirst(DriverRunFilters::bySubjects($subjects)->startedInTerminalSince($since))
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject))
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
