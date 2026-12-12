<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dtos\DriverRunToolCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The way into the driver runs from outside the engine: the runs that work for one subject, and the tool calls and
 * file changes they hold, the newest first.
 */
final readonly class DriverRunStore implements ResourceStore
{
    /**
     * The most runs, tool calls and file changes one read gives.
     */
    private const int READ_LIMIT = 50;

    /**
     * The tools the runs of the subject asked to use, the newest first, each with how it finished.
     *
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOf(string $prefix, string $id): array
    {
        $runs = self::runsOf($prefix, $id);

        return $runs->flatMap->toolCalls(self::READ_LIMIT)->take(self::READ_LIMIT)->values()->all();
    }

    /**
     * The tools of one type the runs of the subject used, such as the subagents they started or the commands they ran,
     * the newest first, each with how it finished.
     *
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOfType(string $prefix, string $id, ToolType $type): array
    {
        $runs = self::runsOf($prefix, $id);
        $calls = $runs->flatMap(static fn (DriverRun $run): array => $run->toolCallsOfType($type, self::READ_LIMIT));

        return $calls->take(self::READ_LIMIT)->values()->all();
    }

    /**
     * The files the runs of the subject changed, the newest first.
     *
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(string $prefix, string $id): array
    {
        $runs = self::runsOf($prefix, $id);

        return $runs->flatMap->fileChangesNewestFirst(self::READ_LIMIT)->take(self::READ_LIMIT)->values()->all();
    }

    /**
     * The run whose turn works for the subject now; none when no turn runs.
     *
     * @return Option<DriverRun>
     */
    public function workingRunOf(string $prefix, string $id): Option
    {
        return DriverRun::query()->withSubject($prefix, $id)->working()->option();
    }

    /**
     * The subjects among these that a turn works for now.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public function workingSubjectsOf(string $prefix, array $ids): array
    {
        return DriverRun::query()->withSubjects($prefix, $ids)->working()->pluck('subject')->values()->all();
    }

    /**
     * The subject of the newest run of the actor whose subject starts with the prefix; none when it has none.
     *
     * @return Option<string>
     */
    public function lastSubjectOf(string $actorId, string $prefix): Option
    {
        $run = DriverRun::query()->ofActorWithSubjectPrefix($actorId, $prefix)->newestFirst()->option();

        return $run->map(static fn (DriverRun $last): string => $last->subject);
    }

    /**
     * The runs of the subject, the newest first.
     *
     * @return Collection<int, DriverRun>
     */
    private static function runsOf(string $prefix, string $id): Collection
    {
        return DriverRun::query()->withSubject($prefix, $id)->newestFirst()->limit(self::READ_LIMIT)->get();
    }
}
