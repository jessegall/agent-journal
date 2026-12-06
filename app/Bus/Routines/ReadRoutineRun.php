<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineRun;
use App\Resolvers\Bus\RoutineRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use PhpOption\Option;

final readonly class ReadRoutineRun
{
    /**
     * @param  RoutineRunResolver<Option<RoutineRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind('selection.id'), Lock]
        private RoutineRunResolver $run,

    ) {}

    public static function forSubject(string|null $runId, RoutineType $type, string $subjectKey): RoutineRun|null
    {
        if ($runId === null) {
            return null;
        }

        $reader = RoutineRecord::readerForId(self::class, $runId);
        $run = $reader->read()->getOrElse(null);

        if ($run === null || $run->subject_key !== $subjectKey || $run->routineType()->key() !== $type->key()) {
            return null;
        }

        return $run;
    }

    /**
     * @return Option<RoutineRun>
     */
    public function read(): Option
    {
        return $this->run->resolve();
    }
}
