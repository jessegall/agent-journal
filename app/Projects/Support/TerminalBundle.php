<?php

declare(strict_types=1);

namespace App\Projects\Support;

use App\Projects\Data\TerminalBundleVersionData;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The launcher bundle the journal serves to its linked folders' stubs: the files of resources/terminal in one tar
 * archive whose bytes depend only on those files, so its SHA-256 names the bundle on every host machine.
 */
final readonly class TerminalBundle
{
    /**
     * The folder the bundle's files come from.
     */
    private const string FOLDER = 'resources/terminal';

    /**
     * A tar archive is written in blocks of this many bytes.
     */
    private const int BLOCK_BYTES = 512;

    public function __construct(private Filesystem $files) {}

    public function version(): TerminalBundleVersionData
    {
        $digest = $this->digest();

        return new TerminalBundleVersionData(substr($digest, 0, 12), $digest);
    }

    /**
     * The archive when the digest names the bundle served now; none for any other digest.
     */
    public function archiveOf(string $digest): string|null
    {
        $archive = $this->archive();

        if (! hash_equals(hash('sha256', $archive), $digest)) {
            return null;
        }

        return $archive;
    }

    private function digest(): string
    {
        return hash('sha256', $this->archive());
    }

    /**
     * Each file as a tar entry in name order, mode 0755 for a script and 0644 otherwise, with no time or owner.
     */
    private function archive(): string
    {
        $folder = base_path(self::FOLDER);
        $names = $this->namesIn($folder);
        $entries = array_map(fn (string $name) => $this->entryOf($name, $this->contentOf($folder, $name)), $names);
        $end = str_repeat("\0", self::BLOCK_BYTES * 2);

        return implode('', $entries).$end;
    }

    /**
     * @return list<string>
     */
    private function namesIn(string $folder): array
    {
        $names = array_map(fn (SplFileInfo $file) => $file->getFilename(), $this->files->files($folder));
        sort($names);

        return $names;
    }

    private function contentOf(string $folder, string $name): string
    {
        return $this->files->get("{$folder}/{$name}");
    }

    private function entryOf(string $name, string $content): string
    {
        $mode = str_ends_with($name, '.sh') ? '0000755' : '0000644';
        $size = sprintf('%011o', strlen($content));
        $header = $this->headerOf($name, $mode, $size);
        $padding = $this->paddingOf(strlen($content));

        return $header.$content.$padding;
    }

    /**
     * A ustar header: name, mode, owner, group, size and time, and the sum of its bytes, counted with blanks where
     * that sum goes.
     */
    private function headerOf(string $name, string $mode, string $size): string
    {
        $fields = [
            str_pad($name, 100, "\0"),
            "{$mode}\0",
            "0000000\0",
            "0000000\0",
            "{$size}\0",
            "00000000000\0",
            '        ',
            '0',
            str_repeat("\0", 100),
            "ustar\0",
            '00',
            str_repeat("\0", 247),
        ];
        $header = implode('', $fields);
        $byteSum = sprintf('%06o', array_sum(array_map(ord(...), str_split($header))));

        return substr_replace($header, "{$byteSum}\0 ", 148, 8);
    }

    private function paddingOf(int $length): string
    {
        $remainder = $length % self::BLOCK_BYTES;

        if ($remainder === 0) {
            return '';
        }

        return str_repeat("\0", self::BLOCK_BYTES - $remainder);
    }
}
