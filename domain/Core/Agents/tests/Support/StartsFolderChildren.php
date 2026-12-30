<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Starts a child agent on the machine of a user, where it stays in its own copy of the project.
 */
trait StartsFolderChildren
{
    use RecordsNativeChildren;

    /**
     * The copy of the project the child agent works in.
     */
    private const string FOLDER = '/Users/ada/.local/share/journal/worktrees/ada-builder/project';

    /**
     * A child agent on the user's machine whose brief names a folder, with the id of its run.
     *
     * @param  string  $folder
     * @return array{AgentResource, string}
     */
    private function childWithRun(string $folder = self::FOLDER): array
    {
        $parent = $this->terminalAgent();
        $child = $this->terminalAgent();
        $inbox = $this->openInbox('Plans', [$parent, $child]);

        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $work = 'Read /Users/ada/plans.';

        $this->asActor($parent, fn () => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $inbox->id, $work, $data),
        ));

        $this->dispatch(new CreateDriverRunCommand(
            $child->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            $child->driver,
            workingFolder: new Some($folder),
        ));

        return [$child, DriverRun::query()->where('actor_id', $child->actorId())->sole()->id];
    }
}
