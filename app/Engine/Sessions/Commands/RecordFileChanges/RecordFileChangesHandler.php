<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordFileChanges;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\GitMove;
use App\Engine\Sessions\Enums\GitMoveType;
use App\Engine\Sessions\GitMoveReader;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\RunFiles;
use Illuminate\Cache\CacheManager;
use Illuminate\Database\DatabaseManager;

#[Handles(RecordFileChangesCommand::class)]
final readonly class RecordFileChangesHandler extends CommandHandler
{
    /**
     * How long the id of a recorded report is kept, in seconds, which is as long as one that was not sent is kept.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    public function __construct(
        private CacheManager $cache,
        private DatabaseManager $database,
        private ShellLineReader $lines,
    ) {}

    /**
     * Records each reported change under the run, those of a native agent's command under that native agent. A report
     * that is sent again, as its first answer got lost, is recorded once.
     */
    public function handle(DriverRun $run, RecordFileChangesData $data): DriverRun
    {
        $key = $data->id->map(static fn (string $id): string => "file-changes:{$run->id}:{$id}");

        if ($key->filter($this->cache->has(...))->isDefined()) {
            return $run;
        }

        $nativeKey = $data->call->flatMap($run->callingNativeKeyOf(...));

        $own = RunFiles::of($run)->withoutChangesOfOthers($data, $nativeKey);

        $gitMove = $data->call->flatMap(fn (string $id): Option => $this->gitMoveOf($run, $id));

        $run->recordFileChanges($own, $nativeKey, $gitMove);

        foreach ($key as $recordedKey) {
            $this->database->connection()->afterCommit(
                fn () => $this->cache->put($recordedKey, true, self::KEPT_SECONDS_LIMIT),
            );
        }

        return $run;
    }

    /**
     * The Git command the call ran, as the run recorded it; none when it ran none or the call is not recorded yet.
     *
     * @param  DriverRun  $run
     * @param  string  $callId
     * @return Option<GitMove>
     */
    private function gitMoveOf(DriverRun $run, string $callId): Option
    {
        return $run->toolCallsWithDriverIds([$callId])
            ->option()
            ->flatMap(static fn (DriverRunHookCall $call): Option => $call->shellCommand())
            ->flatMap(fn (string $line): Option => GitMoveReader::read($this->lines, $line))
            ->map(static fn (GitMoveType $type): GitMove => new GitMove($type, $callId));
    }
}
