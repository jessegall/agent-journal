<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Middleware\ActAsDriverRun;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Keeps a revision file for each connected driver that can check for work without calling the app.
 */
final readonly class DriverWorkSignals
{
    public function __construct(
        private DatabaseManager $database,
        private Filesystem $files,
        private LoggerInterface $log,
        #[Config('journal.driver_work_signals')]
        private string $folder,
    ) {}

    /**
     * Gives the waiter that sent the request the file name and its revision, before the controller looks for work.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public function offerTo(Request $request): Option
    {
        try {
            $run = ActAsDriverRun::recordOf($request);
            $offered = $this->offeredSignalOf($run);

            if ($offered->isDefined()) {
                return $offered;
            }

            return $this->signalFor($run->id, offer: true);
        } catch (Throwable $failure) {
            $this->recordFailure($failure);

            return new None();
        }
    }

    /**
     * Changes the run's revision once the work can be read.
     */
    public function changedForRun(string $runId): void
    {
        $this->afterCommit(fn () => $this->signalFor($runId));
    }

    /**
     * Changes the revisions of the actor's open terminal runs once the actor's work can be read.
     */
    public function changedForActor(string $actorId): void
    {
        $this->afterCommit(fn () => $this->signalActor($actorId));
    }

    /**
     * Removes the file once the run's end is committed.
     */
    public function ended(string $runId): void
    {
        $this->afterCommit(fn () => $this->forgetRun($runId));
    }

    /**
     * Removes revision files left behind by runs that are gone.
     */
    public function removeOrphans(): void
    {
        if (! $this->files->isDirectory($this->folder)) {
            return;
        }

        $files = $this->files->files($this->folder);

        if ($files === []) {
            return;
        }

        $active = self::terminalRuns()->notEnded()->get(['id', 'token_hash'])->map(self::nameOf(...))->flip();

        foreach ($files as $file) {
            $name = $file->getFilename();

            if (preg_match('/\A[0-9a-f]{64}\z/', $name) === 1 && ! $active->has($name)) {
                $this->files->delete($file->getPathname());
            }
        }
    }

    /**
     * Writes only committed changes and leaves delivery to polling when the file is unavailable.
     */
    private function afterCommit(Closure $operation): void
    {
        $this->database->connection()->afterCommit(function () use ($operation): void {
            if (! $this->files->isDirectory($this->folder)) {
                return;
            }

            try {
                $operation();
            } catch (Throwable $failure) {
                $this->recordFailure($failure);
            }
        });
    }

    /**
     * Signals the open runs that can collect an actor's notices.
     */
    private function signalActor(string $actorId): void
    {
        $ids = self::terminalRuns()->forActors([$actorId])->notEnded()->pluck('id');

        foreach ($ids as $id) {
            $this->signalFor($id);
        }
    }

    /**
     * Keeps creation and replacement ordered with the run's end. An absent file means the waiter has not asked for one.
     *
     * @return Option<string>
     */
    private function signalFor(string $runId, bool $offer = false): Option
    {
        return $this->database->transaction(function () use ($runId, $offer): Option {
            $run = self::terminalRuns()->whereKey($runId)->notEnded()->lockForUpdate()->option();

            return $run->flatMap($this->writeSignal(?, $offer));
        });
    }

    /**
     * The file name and revision the waiter was offered before, read without a lock as a file is only ever replaced
     * whole; none before the first.
     *
     * @return Option<string>
     */
    private function offeredSignalOf(DriverRun $run): Option
    {
        $name = self::nameOf($run);
        $path = $this->folder.'/'.$name;

        if (! $this->files->isFile($path)) {
            return new None();
        }

        return new Some($name.':'.$this->files->get($path));
    }

    /**
     * Creates a file on request, or atomically advances a file the waiter already reads.
     *
     * @return Option<string>
     */
    private function writeSignal(DriverRun $run, bool $offer): Option
    {
        $name = self::nameOf($run);
        $path = $this->folder.'/'.$name;

        if ($this->files->isFile($path)) {
            $previous = $this->files->get($path);
        } else {
            $previous = '';
        }

        if ($previous === '' && ! $offer) {
            return new None();
        }

        if ($previous !== '' && $offer) {
            return new Some($name.':'.$previous);
        }

        $revision = (string) max(1 + (int) $previous, (int) (microtime(true) * 1_000_000));
        $this->files->ensureDirectoryExists($this->folder);
        $this->files->replace($path, $revision, 0644);

        return new Some($name.':'.$revision);
    }

    /**
     * Removes the ended run's file without affecting a new run that reuses its connection token.
     */
    private function forgetRun(string $runId): void
    {
        foreach (self::terminalRuns()->whereKey($runId)->option() as $run) {
            $name = self::nameOf($run);
            $path = $this->folder.'/'.$name;
            $this->files->delete($path);
        }
    }

    /**
     * Gives the runs that have a terminal waiter.
     *
     * @return ModelQuery<DriverRun>
     */
    private static function terminalRuns(): ModelQuery
    {
        return DriverRun::query()->where('type', DriverRunType::Terminal);
    }

    /**
     * Records the kind of signal failure without logging the file name.
     */
    private function recordFailure(Throwable $failure): void
    {
        $this->log->warning('Driver work signal unavailable', ['failure' => $failure::class]);
    }

    /**
     * Gives the opaque file name that cannot authorize a request to the app.
     */
    private static function nameOf(DriverRun $run): string
    {
        return DriverRun::hashOf($run->id.':'.$run->token_hash);
    }
}
