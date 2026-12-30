<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerImage;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Reads which files of the journal outside its folder an image takes along: its Dockerfile names each on a line
 * `# Shares: <path>`, and the build finds it under `shared/`.
 */
final readonly class SharedBuildFiles
{
    private const string LINE = '# Shares: ';

    private const string FOLDER = 'shared/';

    public function __construct(private Filesystem $files) {}

    /**
     * The path of each file on disk, by its path in the build; empty when the image shares none.
     *
     * @param  DockerImage  $image
     * @return array<string, string>
     */
    public function of(DockerImage $image): array
    {
        $shared = [];

        foreach (explode("\n", $this->files->get($image->dockerfile())) as $line) {
            if (Str::startsWith($line, self::LINE)) {
                $path = trim(Str::after($line, self::LINE));
                $shared[self::FOLDER.$path] = base_path($path);
            }
        }

        return $shared;
    }
}
