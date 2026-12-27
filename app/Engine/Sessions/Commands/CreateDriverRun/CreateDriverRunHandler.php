<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\TransactionLock;
use App\Engine\Sessions\Dto\CreateDriverRunData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\WorkScope;
use App\Engine\Sessions\RunSubjectReader;
use Illuminate\Database\ConnectionInterface;

#[Handles(CreateDriverRunCommand::class)]
final readonly class CreateDriverRunHandler extends CommandHandler
{
    public function __construct(private RunSubjectReader $subjects, private ConnectionInterface $database) {}

    /**
     * Creates the driver run in the period of work that is open for the actor, and ends the runs it still had there.
     * Two starts of the actor wait for each other, so they never leave two.
     */
    public function handle(CreateDriverRunCommand $command, Actor $actor): DriverRun
    {
        TransactionLock::named($this->database, "driver-runs:{$command->actorId}")->acquire();

        $subject = $this->subjects->subjectOf($command->recordId);

        $this->endOpenRunsOn($subject, $command->actorId);

        $this->leaveCutOffRunsOn($subject, $command->actorId);

        $added = array_unique(array_diff($command->addedSubjects, [$subject]));

        $data = new CreateDriverRunData(
            subject: $subject,
            tokenHash: $command->tokenHash,
            driver: $command->driver,
            type: $command->type,
            workingFolder: $command->workingFolder,
            driverImage: $command->driverImage,
            folderKey: $command->folderKey,
            addedSubjects: array_values($added),
            executionHost: $command->executionHost,
        );

        return DriverRun::create($actor, WorkScope::openFor($actor, $subject), $data);
    }

    /**
     * Ends the open runs of the actor on the subject, so their drivers may no longer act for it.
     */
    private function endOpenRunsOn(string $subject, string $actorId): void
    {
        $open = DriverRun::query()->forOrigin($actorId, $subject)->notEnded();

        foreach ($open->lockForUpdate()->get() as $run) {
            $run->end();
        }
    }

    /**
     * Has nothing else go on with the runs of the actor on the subject that were cut off.
     */
    private function leaveCutOffRunsOn(string $subject, string $actorId): void
    {
        foreach (DriverRun::query()->forOrigin($actorId, $subject)->toGoOn()->lockForUpdate()->get() as $run) {
            $run->leaveCutOff();
        }
    }
}
