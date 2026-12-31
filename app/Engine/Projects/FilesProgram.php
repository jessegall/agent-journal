<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Str;

/**
 * The program that reads the files of a project (rust/files), kept in the folder the Docker of the agents shares, once
 * for each build of it.
 */
#[Scoped]
final readonly class FilesProgram
{
    private const int SECONDS_LIMIT = 10;

    private const int RUNNABLE = 0755;

    public function __construct(
        private Factory $http,
        private Filesystem $files,
        #[Config('journal.hooks.address')]
        private string $address,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedFolder,
    ) {}

    /**
     * The path of the program of the running version, which is fetched from the service that holds it.
     */
    public function path(): string
    {
        $program = $this->http->baseUrl($this->address)
            ->timeout(self::SECONDS_LIMIT)
            ->get('/files-program')
            ->throw()
            ->body();

        $folder = "{$this->sharedFolder}/readers/programs";
        $path = "{$folder}/".hash('sha256', $program);

        if (! $this->files->exists($path)) {
            $this->files->ensureDirectoryExists($folder);

            // Named once it is whole, as another worker may start it at the same moment.
            $written = "{$path}.".Str::lower((string) Str::ulid());

            $this->files->put($written, $program);
            $this->files->chmod($written, self::RUNNABLE);
            $this->files->move($written, $path);
        }

        return $path;
    }
}
