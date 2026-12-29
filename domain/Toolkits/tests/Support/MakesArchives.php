<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Illuminate\Support\Str;
use ZipArchive;

/**
 * Makes small release archives on disk for a test, each file of them given as its path and its bytes.
 */
trait MakesArchives
{
    /**
     * A program for the platform: only the header that says so, then the text.
     */
    protected function program(string $platform, string $text = 'demo'): string
    {
        $machine = $platform === 'linux/arm64' ? 0xB7 : 0x3E;

        return "\x7fELF".str_repeat("\0", 14).pack('v', $machine).$text;
    }

    /**
     * A ZIP archive of the files.
     *
     * @param  array<string, string>  $files
     * @return string
     */
    protected function zipArchiveOf(array $files): string
    {
        $path = $this->archivePath('zip');
        $archive = new ZipArchive();

        $archive->open($path, ZipArchive::CREATE);

        foreach ($files as $name => $bytes) {
            $archive->addFromString($name, $bytes);
        }

        $archive->close();

        return $path;
    }

    /**
     * A tar.gz archive of the files, written block by block so it can hold what no packer would write.
     *
     * @param  array<string, string>  $files
     * @param  array<string, string>  $links  each link by its path, with where it points
     * @return string
     */
    protected function tarOf(array $files, array $links = []): string
    {
        $path = $this->archivePath('tar.gz');
        $bytes = '';

        foreach ($links as $name => $target) {
            $bytes .= $this->tarHeader($name, 0, '2', $target);
        }

        foreach ($files as $name => $content) {
            if (strlen($name) > 100) {
                $bytes .= $this->tarHeader('././@LongLink', strlen($name) + 1, 'L').$this->tarBlocks("{$name}\0");
            }

            $bytes .= $this->tarHeader(substr($name, 0, 100), strlen($content), '0').$this->tarBlocks($content);
        }

        file_put_contents($path, gzencode($bytes.str_repeat("\0", 1024)));

        return $path;
    }

    /**
     * The header block of one entry, with its digest.
     */
    private function tarHeader(string $name, int $size, string $type, string $target = ''): string
    {
        $head = pack(
            'a100a8a8a8a12a12',
            $name,
            '0000755',
            '0000000',
            '0000000',
            sprintf('%011o', $size),
            '00000000000',
        );

        $tail = pack('a1a100a6a2a32a32a8a8a155a12', $type, $target, "ustar\0", '00', '', '', '', '', '', '');
        $sum = array_sum(unpack('C*', $head.str_repeat(' ', 8).$tail));

        return $head.sprintf("%06o\0 ", $sum).$tail;
    }

    /**
     * The bytes filled up to whole blocks.
     */
    private function tarBlocks(string $bytes): string
    {
        return str_pad($bytes, (int) ceil(strlen($bytes) / 512) * 512, "\0");
    }

    /**
     * A path of its own for one archive, gone with the test's scratch folder.
     */
    private function archivePath(string $ending): string
    {
        $folder = storage_path('framework/testing/archives');

        if (! is_dir($folder)) {
            mkdir($folder, recursive: true);
        }

        return "{$folder}/".Str::ulid().".{$ending}";
    }
}
