<?php

declare(strict_types=1);

namespace Tests\Install;

use Symfony\Component\Process\Process;

/**
 * A release that names a digest for each of the journal's images, and the texts a script says of them.
 */
trait NamesReleaseImages
{
    /**
     * The text a script prints for the key, as the terminal texts hold it.
     */
    private function terminalText(string $key): string
    {
        $texts = (string) file_get_contents(dirname(__DIR__, 2).'/resources/terminal/texts.tsv');

        preg_match('/^'.preg_quote($key, '/')."\t(.*)$/m", $texts, $found);

        return $found[1] ?? '';
    }

    /**
     * Writes the list into the release, made from the compose file as the one file a build takes along.
     */
    private function nameReleaseImages(ReleaseRepository $repository, string $home, string $compose): void
    {
        $folder = $home.'/inputs';
        $ignore = "*\n!compose.yaml\n";

        mkdir($folder);
        file_put_contents("{$folder}/.dockerignore", $ignore);
        copy($compose, "{$folder}/compose.yaml");

        $process = new Process([
            'sh', '-c', '. "$1"; print_image_inputs_digest "$2"', 'sh',
            dirname(__DIR__, 2).'/scripts/lib/image-inputs.sh', $folder,
        ]);
        $process->mustRun();

        $digest = 'sha256:'.str_repeat('a', 64);
        $names = ['app', 'artifact-viewer', 'credentials', 'hooks', 'tunnel', 'web'];
        $images = array_fill_keys($names, ['amd64' => $digest, 'arm64' => $digest]);

        $repository->write('.dockerignore', $ignore)
            ->write('installer/images.json', (string) json_encode([
                'inputs' => trim($process->getOutput()),
                'images' => $images,
            ]));
    }
}
