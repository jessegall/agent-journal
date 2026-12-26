<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\OpenObservedRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\TransactionLock;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\WorkScope;
use App\Engine\Sessions\RunSubjectReader;
use Illuminate\Database\ConnectionInterface;

#[Handles(OpenObservedRunCommand::class)]
final readonly class OpenObservedRunHandler extends CommandHandler
{
    public function __construct(private RunSubjectReader $subjects, private ConnectionInterface $database) {}

    /**
     * Opens the run in the period of work that is open for the native agent. Two calls at once wait for each other, so
     * they open one.
     */
    public function handle(OpenObservedRunCommand $command, Actor $actor): DriverRun
    {
        TransactionLock::named($this->database, "native-run:{$command->nativeKey}")->acquire();

        foreach (DriverRun::query()->openOfNative($command->nativeKey)->option() as $open) {
            return $open;
        }

        $host = DriverRun::query()->findOrFail($command->hostRunId);
        $subject = $this->subjects->subjectOf($command->recordId);

        return DriverRun::openObserved(
            $actor,
            WorkScope::openFor($actor, $subject),
            $host,
            $subject,
            $command->nativeKey,
        );
    }
}
