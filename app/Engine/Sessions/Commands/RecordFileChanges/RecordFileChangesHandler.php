<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordFileChanges;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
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

    public function __construct(private CacheManager $cache, private DatabaseManager $database) {}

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

        $run->recordFileChanges($own, $nativeKey);

        foreach ($key as $recordedKey) {
            $this->database->connection()->afterCommit(
                fn () => $this->cache->put($recordedKey, true, self::KEPT_SECONDS_LIMIT),
            );
        }

        return $run;
    }
}
