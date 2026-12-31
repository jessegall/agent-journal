<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Jobs\FetchProgram;
use Domain\Machines\Models\MachineProgram;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Gives a new line the verified program chosen by this journal.
 */
final readonly class SealedPrograms implements SealedProgramSource
{
    public function __construct(
        private ProgramDownload $download,
        private Filesystem $files,
        private Dispatcher $jobs,
    ) {}

    #[Override]
    public function sealed(): Option
    {
        $version = $this->download->version();

        foreach (MachineProgram::kept($version) as $program) {
            $files = [];

            foreach (ProgramDownload::SYSTEMS as $system) {
                $path = ProgramDownload::FOLDER."/{$version}/journal-machine-{$system}";

                if (! isset($program->digests[$system]) || ! $this->files->isFile($path)) {
                    return new None();
                }

                $files[$system] = $path;
            }

            return new Some(new SealedProgram($version, $program->digests, $files));
        }

        return new None();
    }

    #[Override]
    public function fetch(): void
    {
        $version = $this->download->version();

        if (MachineProgram::startFetch($version) || MachineProgram::retryRefused($version)) {
            $this->jobs->dispatch(new FetchProgram());
        }
    }

    #[Override]
    public function fetchAgain(): void
    {
        $version = $this->download->version();

        if (MachineProgram::startFetch($version) || MachineProgram::retryRefusedNow($version)) {
            $this->jobs->dispatch(new FetchProgram());
        }
    }

    #[Override]
    public function isRefused(): bool
    {
        return MachineProgram::isRefused($this->download->version());
    }
}
