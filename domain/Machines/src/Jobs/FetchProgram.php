<?php

declare(strict_types=1);

namespace Domain\Machines\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use Domain\Machines\Commands\KeepProgram\KeepProgramCommand;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Commands\SendProgram\SendProgramCommand;
use Domain\Machines\Commands\TellLineRequests\TellLineRequestsCommand;
use Domain\Machines\Exceptions\ProgramReleaseInvalid;
use Domain\Machines\Exceptions\ProgramServiceRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ConnectionSecrets;
use Domain\Machines\Support\ProgramDownload;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Downloads, verifies and records the machine release shipped with this journal.
 */
#[Tries(self::ATTEMPTS)]
final class FetchProgram implements Job, ShouldQueue
{
    use InteractsWithQueue;

    private const int ATTEMPTS = 5;

    /**
     * How long it waits after each attempt that did not get the release.
     */
    private const array RETRY_SECONDS = [60, 300, 900, 3600];

    /**
     * The most machines the journal has connected at once.
     */
    private const int MACHINES_LIMIT = 50;

    /**
     * The most waiting presses answered at once.
     */
    private const int REQUESTS_LIMIT = 50;

    public string $connection = 'long';

    /**
     * Keeps the verified release and makes the lines that waited for it; a failure shows at once, also before another
     * attempt.
     */
    public function handle(
        CommandBus $commands,
        CurrentActor $current,
        ProgramDownload $download,
        Factory $http,
        Filesystem $files,
        ConnectionSecrets $secrets,
        #[Config('journal.connection_service.address')]
        string $serviceAddress,
    ): void {
        $version = $download->version();

        // A later attempt fetches only when nobody else has fetched or refused the release in the meantime.
        if ($this->attempts() > 1 && ! MachineProgram::retryRefused($version)) {
            return;
        }

        try {
            $this->fetch($download, $http, $files, $commands, $secrets, $serviceAddress);

            if (MachineProgram::kept($version)->isDefined()) {
                $this->answerWaiting($commands, $current);
            }
        } catch (HttpClientException|ProgramServiceRefused|ProgramReleaseInvalid $failure) {
            $this->refuse($commands, $version, 'download', $failure->getMessage());

            $this->tryLater();
        } catch (Throwable $failure) {
            $this->refuse($commands, $version, 'download', $failure->getMessage());

            throw $failure;
        }
    }

    /**
     * Records when the release remains unavailable after the scheduled attempts.
     */
    public function failed(Throwable $failure): void
    {
        $download = app(ProgramDownload::class);

        $this->refuse(app(CommandBus::class), $download->version(), 'download', $failure->getMessage());
    }

    /**
     * Puts the job back to try again later, while it has attempts left.
     */
    private function tryLater(): void
    {
        if ($this->attempts() < self::ATTEMPTS) {
            $this->release(self::RETRY_SECONDS[$this->attempts() - 1]);
        }
    }

    /**
     * Downloads the release, has connections check it and keeps its digests.
     */
    private function fetch(
        ProgramDownload $download,
        Factory $http,
        Filesystem $files,
        CommandBus $commands,
        ConnectionSecrets $secrets,
        string $serviceAddress,
    ): void {
        $version = $download->version();

        if (! MachineProgram::needsFetch($version)) {
            return;
        }

        $digests = [];
        $transfer = bin2hex(random_bytes(32));
        $secret = $secrets->forService()->getOrThrow(new RuntimeException('The connection service secret is missing.'));
        $address = rtrim($serviceAddress, '/')."/programs/{$version}";
        $connection = $http->withoutRedirecting()->connectTimeout(3)->timeout(60);

        $connection->withToken($secret)->withHeader('Journal-Program-Transfer', $transfer);

        try {
            foreach ($download->release($version) as $name => $body) {
                $digests[$name] = hash('sha256', $body);

                $this->assertStatus($connection->withBody($body, 'application/octet-stream')->put("{$address}/{$name}"), 204);
            }

            foreach ($download->trust() as $name => $body) {
                $this->assertStatus($connection->withBody($body, 'application/octet-stream')->put("{$address}/{$name}"), 204);
            }

            $listDigest = $digests['manifest.json'];
            $body = json_encode(['digest' => $listDigest], JSON_THROW_ON_ERROR);
            $answer = $connection->withBody($body, 'application/json')->post("{$address}/check");

            if ($answer->status() === 422) {
                $this->refuse($commands, $version, 'seal', 'The connection service did not accept the seal.');

                return;
            }

            $this->assertStatus($answer, 200);

            if (! $this->hasDownloadedFiles($files, $version, $digests)) {
                $this->refuse($commands, $version, 'files', 'The stored files differ from the download.');

                return;
            }

            $programs = [];

            foreach (ProgramDownload::SYSTEMS as $system) {
                $programs[$system] = $digests["journal-machine-{$system}"];
            }

            $commands->dispatch(new KeepProgramCommand($version, $listDigest, $programs));

            foreach (Machine::query()->runningProcesses()->limit(self::MACHINES_LIMIT)->pluck('id') as $machineId) {
                $commands->dispatch(new SendProgramCommand($machineId));
            }
        } finally {
            try {
                $connection->delete("{$address}/stage");
            } catch (ConnectionException) {
                // A failed cleanup does not change the result of fetching or verifying the release.
            }
        }
    }

    /**
     * Makes the line of each waiting press as the one who pressed; one that is refused stays, and its page shows why.
     */
    private function answerWaiting(CommandBus $commands, CurrentActor $current): void
    {
        $waiting = MachineLineRequest::query()->oldest('id')->limit(self::REQUESTS_LIMIT)->get();
        $isRefused = false;

        foreach ($waiting as $request) {
            $command = new OfferProcessLineCommand(Option::ensure($request->machine_id));

            try {
                $current->actingAs($request->actor_id, static fn (): mixed => $commands->dispatch($command));
            } catch (DomainRefusal) {
                $isRefused = true;
            }
        }

        if ($isRefused) {
            $commands->dispatch(new TellLineRequestsCommand());
        }
    }

    /**
     * Records why the release was not kept, warns about it and raises the change of each press that waits for it.
     */
    private function refuse(CommandBus $commands, string $version, string $reason, string $detail): void
    {
        MachineProgram::refuse($version, $reason);

        Log::warning("The program that reads files could not be fetched ({$reason}).", [
            'version' => $version,
            'detail' => $detail,
        ]);

        $commands->dispatch(new TellLineRequestsCommand());
    }

    /**
     * Checks that the contents stored by connections match the ones fetched directly from GitHub.
     *
     * @param  Filesystem  $files
     * @param  string  $version
     * @param  array<string, string>  $digests
     * @return bool
     */
    private function hasDownloadedFiles(Filesystem $files, string $version, array $digests): bool
    {
        foreach ($digests as $name => $digest) {
            $path = ProgramDownload::FOLDER."/{$version}/{$name}";

            $isMissing = ! $files->isFile($path) || $files->size($path) > ProgramDownload::PROGRAM_BYTES;

            if ($isMissing || $files->hash($path, 'sha256') !== $digest) {
                return false;
            }
        }

        return true;
    }

    /**
     * Requires the connection service's acknowledgement for this step.
     */
    private function assertStatus(Response $response, int $status): void
    {
        if ($response->status() !== $status) {
            throw ProgramServiceRefused::withStatus($response->status());
        }
    }
}
