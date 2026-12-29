<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Support\JoinLink;
use App\Models\User;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Integrations\Models\ServiceIcon;
use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes what calls the journal from outside a browser: a run of an agent and a linked folder, each with its key, and
 * the codes of links that were given out.
 */
trait MakesOutsideCallers
{
    /**
     * What the run of an agent sends with every call.
     */
    protected const string RUN_TOKEN = 'token-of-the-run-that-calls';

    /**
     * The token of the run in which the agent of the central chat calls its tools.
     */
    protected const string AGENT_TOKEN = 'token-of-the-agent-that-calls';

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

        $inboxId = $this->recordIds['chats/{inbox}'];

        $this->dispatch(new CreateDriverRunCommand(
            $this->agentIn($inboxId)->actorId(),
            $inboxId,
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

        [, $projectCode] = $this->waitingProjectWithoutFolder($viewer);

        $this->recordIds['install/{code}'] = $projectCode;
        $this->recordIds['github/{code}'] = $this->codeOf($this->waitingAccount($viewer)->id);
        $this->recordIds['integrations/icons/{icon}'] = ServiceIcon::query()->firstOrFail()->id;
        $this->recordIds['join/{user}'] = Str::after(
            $this->domain(JoinLink::class)->to($this->invitedUser()),
            '/join/',
        );
        $this->recordIds['records/{type}'] = 'document';
        $this->recordIds['records/{type}/{id}'] = $this->recordIds['documents/{document}'];
        $this->recordIds['settings/domains/{domain}'] = 'scripts';
        $this->recordIds['chats/{inbox}/uploads/{upload}'] = $this->fileIn($inboxId);
        $this->noteInput('uploads_read', [
            'inbox' => $inboxId,
            'upload' => $this->recordIds['chats/{inbox}/uploads/{upload}'],
        ]);
        $this->noteInput('ShareUploadCommand', [
            'target' => $inboxId,
            'upload' => $this->recordIds['chats/{inbox}/uploads/{upload}'],
        ]);
        $this->recordIds['{fallbackPlaceholder}'] = self::NOWHERE;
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
