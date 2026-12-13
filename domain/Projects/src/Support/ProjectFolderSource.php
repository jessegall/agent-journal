<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Projects\Contracts\WorkingFolderSource;
use App\Engine\Projects\Dtos\WorkingFolder;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\ProjectCheckout;
use Override;
use PhpOption\Option;

/**
 * Gives an actor its folder in a project: the project folder or its separate copy, mounted at /projects/current.
 */
final readonly class ProjectFolderSource implements WorkingFolderSource
{
    /**
     * Where an actor's project folder stands in its container.
     */
    public const string FOLDER = '/projects/current';

    public function __construct(private FolderSourceResolver $folderSources, private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folderFor(Actor $actor): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actor->getKey())->option();

        return $checkout->map(fn (ProjectCheckout $active): WorkingFolder => $this->folderOf($actor, $active));
    }

    /**
     * The checkout's folder, refused while it is not ready or another actor writes in the project folder.
     */
    private function folderOf(Actor $actor, ProjectCheckout $checkout): WorkingFolder
    {
        $this->assertReady($checkout);

        if ($checkout->isInProjectFolder()) {
            $this->lockProjectFolder($actor, $checkout);
        }

        $storage = $checkout->project->getStorage($checkout->storage_id);

        $mount = Mount::from([
            'source' => $this->folderSources->sourceOf($storage),
            'target' => self::FOLDER,
            'isReadOnly' => false,
        ]);

        return WorkingFolder::from(['path' => self::FOLDER, 'mounts' => [$mount]]);
    }

    /**
     * Lets the actor write in the project folder until its turns and commands really ended; refused while another writes.
     */
    private function lockProjectFolder(Actor $actor, ProjectCheckout $checkout): void
    {
        $data = CreateStorageLockData::from(['holderName' => $actor->name()]);
        $command = new CreateStorageLockCommand($checkout->project_id, $checkout->storage_id, $actor->getKey(), $data);

        $this->commands->dispatch($command);
    }

    /**
     * Refuses a checkout that is still being prepared or could not be prepared, so an agent never works in an empty folder.
     */
    private function assertReady(ProjectCheckout $checkout): void
    {
        match ($checkout->status) {
            ProjectCheckoutStatus::Ready, ProjectCheckoutStatus::Ended => null,
            ProjectCheckoutStatus::Preparing => throw ProjectRefused::folderPreparing(),
            ProjectCheckoutStatus::Failed => throw ProjectRefused::checkoutNotPrepared(),
        };
    }
}
