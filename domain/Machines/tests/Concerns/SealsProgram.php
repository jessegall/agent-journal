<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Concerns;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Enums\ProgramSystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Stands in for the job that fetches the program and checks its seal: the journal holds one, made of files of the test.
 */
trait SealsProgram
{
    /**
     * A program whose file for each system is the body given, or else says which system it is and writes down how it
     * was started.
     */
    protected function sealProgram(string $version = '1.0.0', string $body = ''): SealedProgram
    {
        $folder = sys_get_temp_dir().'/journal-program-'.Str::random(8);
        $files = [];
        $digests = [];

        File::ensureDirectoryExists($folder);

        foreach (ProgramSystem::cases() as $system) {
            $file = "{$folder}/{$system->value}";

            $started = "printf '%s\\n' \"\$JOURNAL_MACHINE_CODE\" \"\$@\" > \"\$STARTED\"";

            File::put($file, $body === '' ? "#!/bin/sh\n# {$system->value}\n{$started}\n" : $body);

            $files[$system->value] = $file;
            $digests[$system->value] = hash_file('sha256', $file);
        }

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $program = new SealedProgram($version, $digests, $files);

        $this->app->instance(SealedProgramSource::class, new class($program) implements SealedProgramSource
        {
            public function __construct(private readonly SealedProgram $program) {}

            public function sealed(): Option
            {
                return new Some($this->program);
            }

            public function fetch(): void {}

            public function fetchAgain(): void {}

            public function isRefused(): bool
            {
                return false;
            }
        });

        return $program;
    }
}
