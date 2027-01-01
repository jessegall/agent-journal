<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Data\ChatFolderData;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalChatFolders;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalChatFolders::class)]
final class TerminalChatFoldersTest extends EngineTestCase
{
    use LinksFolders;

    private const string FOLDER = '/Users/someone/journal';

    private const string MARK = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string OTHER_MARK = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_a_folder_stays_offered_once_its_machine_has_another_name(): void
    {
        $project = $this->linkedProject($this->actor());

        $this->connect($project, 'first', 'mac.home', self::MARK);

        $this->assertSame([self::FOLDER], $this->offeredPaths());
    }

    public function test_the_folder_of_one_machine_is_never_offered_for_another_of_the_same_name(): void
    {
        $project = $this->linkedProject($this->actor());

        $first = $this->connect($project, 'first', 'mac.home', self::MARK);
        $second = $this->connect($project, 'second', 'mac.home', self::OTHER_MARK);

        $folders = $this->domain(TerminalChatFolders::class);

        $offered = array_map(static fn (ChatFolderData $folder): string => $folder->id, $folders->folders());

        $this->assertSame([$first->id], $offered);

        $this->assertTrue($folders->placeOf($first->id)->isDefined());
        $this->assertTrue($folders->placeOf($second->id)->isEmpty());
    }

    public function test_two_linked_machines_with_one_path_are_offered_each_by_their_own_name(): void
    {
        $project = $this->linkedProject($this->actor());
        $this->dispatch(new CreateProjectLinkCommand($project->id));
        $code = $project->fresh()->links()->get()
            ->firstOrFail(static fn (ProjectLink $link): bool => $link->isWaitingOnCode())
            ->oneTimeCode()
            ->get();
        $data = LinkProjectFolderData::new($code, 'linux-box', self::FOLDER);
        $this->dispatch(new LinkProjectFolderCommand($project->id, $data));

        $this->connect($project, 'first', 'linux-box', self::MARK);
        $this->connect($project, 'second', 'stranger', self::OTHER_MARK);

        $this->assertSame([self::FOLDER], $this->offeredPaths());
        $this->assertSame(
            0,
            $project->fresh()->links()->whereNotNull('machine_mark')->count(),
        );
    }

    /**
     * A project whose folder the actor linked on a machine that was then called mac-1.home.
     */
    private function linkedProject(Actor $actor): Project
    {
        $this->linkedFolderKey($actor, machine: 'mac-1.home');

        return Project::query()->sole();
    }

    /**
     * The chat of a terminal that connected from the folder.
     */
    private function connect(Project $project, string $start, string $machine, string $mark): TerminalChat
    {
        $run = $this->dispatch(new RegisterTerminalSessionCommand(
            $project->id,
            TerminalAgentData::new('Grace', 'gpt-6-luna', 'low'),
            DriverRun::hashOf($start),
            new CodexAccountProvider(),
            CreateTerminalChatData::new($start),
            linkedFolder: new Some(self::FOLDER),
            machineMark: new Some($mark),
            machineName: new Some($machine),
        ));

        return TerminalChat::query()->forRun($run->id)->firstOrFail();
    }

    /**
     * The paths of the folders offered to the viewer.
     *
     * @return list<string>
     */
    private function offeredPaths(): array
    {
        return array_map(
            static fn (ChatFolderData $folder): string => $folder->path->get(),
            $this->domain(TerminalChatFolders::class)->folders(),
        );
    }
}
