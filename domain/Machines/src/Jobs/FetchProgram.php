<?php

declare(strict_types=1);

namespace Domain\Machines\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Machines\Commands\SendProgram\SendProgramCommand;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ConnectionSecrets;
use Domain\Machines\Support\ProgramDownload;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use RuntimeException;
use Throwable;

/**
 * Downloads, verifies and records the machine release shipped with this journal.
 */
#[Tries(5)]
#[Backoff([60, 300, 900, 3600])]
final class FetchProgram implements Job, ShouldQueue
{
    public string $connection = 'long';

    /**
     * The most machines the journal has connected at once.
     */
    private const int MACHINES_LIMIT = 50;

    /**
     * Keeps the verified release and the digests of the files fetched directly from GitHub.
     */
    public function handle(
        ProgramDownload $download,
        Factory $http,
        Filesystem $files,
        CommandBus $commands,
        ConnectionSecrets $secrets,
        #[Config('journal.connection_service.address')]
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

                $this->requireStatus($connection->withBody($body, 'application/octet-stream')->put("{$address}/{$name}"), 204);
            }

            foreach ($download->trust() as $name => $body) {
                $this->requireStatus($connection->withBody($body, 'application/octet-stream')->put("{$address}/{$name}"), 204);
            }

            $listDigest = $digests['manifest.json'];
            $body = json_encode(['digest' => $listDigest], JSON_THROW_ON_ERROR);
            $answer = $connection->withBody($body, 'application/json')->post("{$address}/check");

            if ($answer->status() === 422) {
                MachineProgram::refuse($version, 'seal');

                return;
            }

            $this->requireStatus($answer, 200);

            if (! $this->hasDownloadedFiles($files, $version, $digests)) {
                MachineProgram::refuse($version, 'files');

                return;
            }

            $programs = [];

            foreach (ProgramDownload::SYSTEMS as $system) {
                $programs[$system] = $digests["journal-machine-{$system}"];
            }

            MachineProgram::keep($version, $listDigest, $programs);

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
     * Records when the release remains unavailable after the scheduled attempts.
     */
    public function failed(Throwable $failure): void
    {
        $download = app(ProgramDownload::class);

        MachineProgram::refuse($download->version(), 'download');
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

            if (! $files->isFile($path) || $files->size($path) > ProgramDownload::PROGRAM_BYTES) {
                return false;
            }

            if ($files->hash($path, 'sha256') !== $digest) {
                return false;
            }
        }

        return true;
    }

    /**
     * Requires the connection service's acknowledgement for this step.
     */
    private function requireStatus(Response $response, int $status): void
    {
        if ($response->status() !== $status) {
            throw new RuntimeException("The machine program service returned HTTP {$response->status()}.");
        }
    }
}
