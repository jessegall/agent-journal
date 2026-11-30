<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\ModuleInstallRefused;
use App\Connections\Integrations\Values\ModuleOrigin;
use App\Files\Contracts\Files;
use App\Values\FilePath;
use Closure;
use Illuminate\Process\Factory as Processes;

/**
 * Fetches a module from a public GitHub repository at one ref into a scratch folder, resolving the ref once to the
 * commit it names; nothing of the repository runs, and the folder is gone when the work ends.
 */
final readonly class GithubModules
{
    private const string REPOSITORY = '~^https://github\.com/[A-Za-z0-9._-]+/[A-Za-z0-9._-]+$~';

    private const int FETCH_SECONDS = 120;

    public function __construct(private Files $files, private Processes $processes) {}

    public static function isGithub(string $source): bool
    {
        return preg_match(self::REPOSITORY, rtrim($source, '/')) === 1;
    }

    /**
     * @template T
     *
     * @param  Closure(FilePath, ModuleOrigin): T  $work
     * @return T
     */
    public function fetched(string $repository, string $ref, Closure $work): mixed
    {
        return $this->files->scratchFolder(function (FilePath $folder) use ($repository, $ref, $work) {
            $checkout = $folder->child('module');
            $path = $this->files->realPath($folder).'/module';

            $git = fn (array $arguments) => $this->processes->newPendingProcess()->timeout(self::FETCH_SECONDS)
                ->env(['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1'])
                ->run(['git', '-C', $path, '-c', 'protocol.file.allow=never', ...$arguments]);

            $this->processes->newPendingProcess()->run(['git', 'init', '--quiet', $path])->throw();

            $fetch = [
                'fetch',
                '--quiet',
                '--depth',
                '1',
                '--no-recurse-submodules',
                rtrim($repository, '/'),
                $ref,
            ];

            if (! $git($fetch)->successful()) {
                throw ModuleInstallRefused::notFetched($repository, $ref);
            }

            $git(['checkout', '--quiet', 'FETCH_HEAD'])->throw();
            $commit = trim($git(['rev-parse', 'HEAD'])->throw()->output());

            return $work($checkout, ModuleOrigin::github(rtrim($repository, '/'), $commit));
        });
    }
}
