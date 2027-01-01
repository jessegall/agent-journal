<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Support\JoinLink;
use App\Models\User;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\InLinkedFolder;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Integrations\Models\ServiceIcon;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Dto\ListedFolder;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalSecret;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes what calls the journal from outside a browser: a run of an agent and a linked folder, each with its key, and
 * the codes of links that were given out.
 */
trait MakesOutsideCallers
{
    use TakesStarts;

    /**
     * What the run of an agent sends with every call.
     */
    protected const string RUN_TOKEN = 'token-of-the-run-that-calls';

    /**
     * The token of the run in which the agent of the central chat calls its tools.
     */
    protected const string AGENT_TOKEN = 'token-of-the-agent-that-calls';

    /**
     * The record key for the agent using that run.
     */
    protected const string AGENT_ACTOR = 'tool caller';

    /**
     * What the key of the linked folder is noted under.
     */
    protected const string FOLDER_KEY = 'folder-key';

    /**
     * What the key for the work of agents in that folder is noted under.
     */
    protected const string FOLDER_AGENTS_KEY = 'folder-agents-key';

    /**
     * What stands in the place of a name that leads nowhere.
     */
    private const string NOWHERE = 'nowhere';

    /**
     * Makes them last, as another run of the same agent would end the one that calls.
     */
    private function makeOutsideCallers(): void
    {
        $viewer = $this->viewer();

        $this->dispatch(new RegisterTerminalSessionCommand(
            $this->project(),
            TerminalAgentData::new('Caller', 'haiku', 'low'),
            DriverRun::hashOf(self::RUN_TOKEN),
            new ClaudeAccountProvider(),
            CreateTerminalChatData::new(Str::lower(Str::random())),
        ));

        $recordId = $this->recordIds['chats/{inbox}'];
        $this->recordIds['chats/{inbox}/close-tabs/{side}'] = 'all';
        $agent = $this->agentIn($recordId)->actorId();
        $this->recordIds[self::AGENT_ACTOR] = $agent;
        $this->recordIds['uploads/send/{inbox}/{actor}#{inbox}'] = $recordId;
        $this->recordIds['uploads/send/{inbox}/{actor}#{actor}'] = $agent;

        $this->dispatch(new CreateDriverRunCommand(
            $agent,
            $recordId,
            DriverRun::hashOf(self::AGENT_TOKEN),
            driver: new ClaudeAccountProvider()->agentDriver(),
            workingFolder: None::create(),
        ));

        $linked = $this->readyProject('/projects/linked');

        $this->dispatch(new CreateProjectLinkCommand($linked->id));

        // A folder another project holds would move that link here, so this one has a folder of its own.
        $this->sendReport($linked, $this->linkOf($linked)->oneTimeCode()->get(), '/Users/someone/linked');

        $this->dispatch(new AllowFolderAgentsCommand($linked->id));

        $this->recordIds[self::FOLDER_KEY] = $this->linkOf($linked)->key()->get();
        $this->recordIds[self::FOLDER_AGENTS_KEY] = $this->linkOf($linked)->agentsKey()->get();
        $this->recordIds['projects/transfers/{transfer}'] = $this->transferOf($linked, 'README')->id;

        // Noted, so it stays with its owner when the agent that calls gets records of its own.
        $this->recordIds['linked-project'] = $linked->id;

        // The folder acts as the owner of its project, so the chat it goes on with is theirs.
        $register = new RegisterTerminalSessionCommand(
            $linked->id,
            TerminalAgentData::new('Closed in its folder', 'haiku', 'low'),
            DriverRun::hashOf(Str::random()),
            new ClaudeAccountProvider(),
            CreateTerminalChatData::new(Str::lower(Str::random())),
        );

        $closed = $this->asActor($linked->actor_id, fn (): DriverRunContract => $this->dispatch($register));

        $this->dispatch(new EndDriverRunCommand($closed->id));

        $list = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";
        $previewed = $this->previewedTransferOf($linked, $list, $list);

        $this->recordIds['projects/transfers/{transfer}/files#{transfer}'] = $previewed->id;

        $this->noteInput('POST projects/transfers/{transfer}/files', [
            'digest' => ListedFolder::fromPrinted($list)->digest,
            'paths' => "README\n",
        ]);

        $chat = TerminalChat::query()->forRun($closed->id)->firstOrFail();
        $this->dispatch(new RecordTerminalMachineCommand($chat->id, TerminalSecret::digestOf(self::MARK)));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->noteInput('ContinueTerminalChatHeadlessCommand', ['target' => $chat->id]);
        $this->recordIds['terminal/chats/{chat}'] = $chat->id;
        $wait = new RegisterTerminalSessionCommand(
            $linked->id,
            TerminalAgentData::new('Waiting in its folder', 'gpt-6-luna', 'low'),
            DriverRun::hashOf(Str::random()),
            new CodexAccountProvider(),
            CreateTerminalChatData::new(Str::lower(Str::random())),
            linkedFolder: new Some('/Users/someone/linked'),
            machineName: new Some('laptop'),
        );
        $run = $this->asActor($linked->actor_id, fn (): DriverRunContract => $this->dispatch($wait));
        $waiting = TerminalChat::query()->forRun($run->id)->sole();
        $this->noteWaitingStart($waiting);
        $this->noteFirstStartToRetry($waiting);
        $this->recordIds['terminal/files-program/{system}'] = ProgramSystem::MacArm->value;

        [, $projectCode] = $this->waitingProjectWithoutFolder($viewer);

        $this->recordIds['install/{code}'] = $projectCode;
        $this->recordIds['integrations/icons/{icon}'] = ServiceIcon::query()->firstOrFail()->id;

        $this->recordIds['join/{user}'] = Str::after(
            $this->domain(JoinLink::class)->to($this->invitedUser()),
            '/join/',
        );

        $this->recordIds['records/{type}'] = 'document';
        $this->recordIds['records/{type}/{id}'] = $this->recordIds['documents/{document}'];
        $this->recordIds['settings/domains/{domain}'] = 'scripts';
        $this->recordIds['chats/{inbox}/uploads/{upload}'] = $this->fileIn($recordId);

        $this->noteInput('uploads_read', [
            'inbox' => $recordId,
            'upload' => $this->recordIds['chats/{inbox}/uploads/{upload}'],
        ]);

        $this->noteInput('ShareUploadCommand', [
            'target' => $recordId,
            'upload' => $this->recordIds['chats/{inbox}/uploads/{upload}'],
        ]);

        $this->recordIds['{fallbackPlaceholder}'] = self::NOWHERE;
    }

    /**
     * Keeps a start waiting for the terminal caller to take.
     */
    private function noteWaitingStart(TerminalChat $chat): void
    {
        $now = now();
        $this->travelTo($now->copy()->subSeconds(TerminalChat::REOPEN_SECONDS + 1));
        $this->dispatch(new RecordTerminalMachineCommand($chat->id, TerminalSecret::digestOf(self::MARK)));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new WantTerminalStartCommand($chat->id));
        $this->travelTo($now);

        $this->recordIds['terminal/starts/{chat}'] = $chat->id;
        $this->noteInput('POST terminal/starts/{chat}', $this->takingOf($chat->refresh()));
    }

    /**
     * Keeps a terminal chat whose first start was missed by the machine.
     */
    private function noteFirstStartToRetry(TerminalChat $known): void
    {
        $filters = AgentFilters::forActors($known->agent_actor_id);
        $agent = $this->domain(AgentsApi::class)->findFirst($filters)->get();
        $place = new InLinkedFolder($known->project_id, $known->machine_mark->get(), $known->linked_folder->get());
        $started = $this->domain(ChatApi::class)->createChat(
            $agent->accountId,
            'Waiting for its first start',
            $agent->model->key(),
            $agent->effort->key(),
            place: new Some($place),
        );
        $chat = TerminalChat::query()->inInbox($started->inbox->id)->sole();
        $this->dispatch(new EndFirstStartCommand($chat->id, new Some('The machine missed the first start.')));
        $this->noteInput('RetryFirstStartCommand', ['target' => $chat->id]);
    }

    /**
     * A file given in the chat, by its id.
     */
    private function fileIn(string $inboxId): string
    {
        $file = UploadedFile::fake()->createWithContent('plan.md', '# Plan');

        return $this->dispatch(new CreateUploadCommand($inboxId, CreateUploadData::new($file)))->id;
    }

    /**
     * A user who was invited and did not join yet.
     */
    #[WritesRecords('a user who did not join yet, while every user a test makes has')]
    private function invitedUser(): User
    {
        $user = $this->newActor();

        $user->forceFill(['joined_at' => null])->saveQuietly();

        return $user;
    }
}
