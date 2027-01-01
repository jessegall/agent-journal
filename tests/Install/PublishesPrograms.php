<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Puts a small program of rust/ in a release, and gives what an image of it is asked with.
 */
trait PublishesPrograms
{
    /**
     * Writes the program for the hooks into the next release and gives the digest of its sources.
     */
    private function publishPrograms(ReleaseRepository $repository, string $home): string
    {
        $files = [
            'rust/Cargo.toml' => "[workspace]\n",
            'rust/Cargo.lock' => "version = 4\n",
            'rust/hooks/Cargo.toml' => "[package]\nname = \"hooks\"\n",
            'rust/hooks/src/main.rs' => "fn main() {}\n",
        ];

        foreach (['rust/sources.sh', 'rust/sources.rs', 'rust/sources_build.rs'] as $file) {
            $files[$file] = File::get(base_path($file));
        }

        foreach ($files as $path => $contents) {
            File::ensureDirectoryExists(dirname("{$home}/programs/{$path}"));
            File::put("{$home}/programs/{$path}", $contents);

            $repository->write($path, $contents);
        }

        return trim(Process::run(['sh', "{$home}/programs/rust/sources.sh", 'hooks'])->throw()->output());
    }

    /**
     * The call that asks the programs of an image what they were built from.
     *
     * @return list<string>
     */
    private function questionToImage(string $image, string ...$programs): array
    {
        $library = base_path('scripts/lib/program-sources.sh');
        $code = Process::run(['sh', '-c', '. "$1" && printf %s "$PROGRAM_SOURCES_QUESTION"', 'sh', $library]);

        return ['run', '--rm', '--log-driver', 'none', '--label', '@ANY@', '--network', 'none', '--entrypoint', 'sh', $image, '-c', $code->throw()->output(), 'sh',
            ...$programs];
    }

    /**
     * The call that asks the programs of the image for the hooks.
     *
     * @return list<string>
     */
    private function questionToHooksImage(string $image): array
    {
        return $this->questionToImage($image, 'hooks', 'file-edits', 'connections', '/usr/local/lib/journal-files');
    }
}
