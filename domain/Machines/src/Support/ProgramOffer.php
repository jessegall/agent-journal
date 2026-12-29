<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use Illuminate\Filesystem\Filesystem;

/**
 * The files a newer program goes to a machine with: the list, the seal, the program of its system and the keys of today.
 */
final readonly class ProgramOffer
{
    public function __construct(private ProgramDownload $download, private Filesystem $files) {}

    /**
     * For each file a line with its name and length, then its bytes.
     */
    public function carried(string $version, string $system): string
    {
        $folder = ProgramDownload::FOLDER."/{$version}";
        $carried = [];

        foreach (['manifest.json', 'seal.json', "journal-machine-{$system}"] as $name) {
            $carried[] = $this->framed($name, $this->files->get("{$folder}/{$name}"));
        }

        foreach ($this->download->trust() as $name => $body) {
            $carried[] = $this->framed($name, $body);
        }

        return implode($carried);
    }

    /**
     * One file as it is carried.
     */
    private function framed(string $name, string $body): string
    {
        return $name.' '.strlen($body)."\n".$body;
    }
}
