<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\OpenObservedRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\WorkScope;
use App\Engine\Sessions\RunSubjectReader;

#[Handles(OpenObservedRunCommand::class)]
final readonly class OpenObservedRunHandler extends CommandHandler
{
    public function __construct(private RunSubjectReader $subjects) {}

    /**
     * Opens the run in the period of work that is open for the native agent, or gives back the one that is open.
     */
    public function handle(OpenObservedRunCommand $command, Actor $actor): DriverRun
    {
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
