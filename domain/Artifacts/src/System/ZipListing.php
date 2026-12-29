<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\Option;
use Domain\Artifacts\Support\ArtifactLimits;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * The files a zip names, checked by their names and what kind of entry each is, before anything is read.
 */
final class ZipListing
{
    private const int TYPE_BITS = 0xF000;

    private const int LINK = 0xA000;

    private const array PLAIN = [0, 0x8000, 0x4000];

    private const string UNSAFE = '/\A\/|\\\\|\A[A-Za-z]:|(\A|\/)\.\.?(\/|\z)|\/\/|[\x00-\x1F\x7F]/';

    private const string SYSTEM_FILES = '/\A__MACOSX\/|(\A|\/)\.DS_Store\z/';

    private const string RULES = 'README.md';

    /**
     * @var array<string, string> the spelling of each name and folder by the name without capitals and accents
     */
    private array $spellings = [];

    /**
     * @var array<string, true>
     */
    private array $files = [];

    /**
     * @var list<SystemLine>
     */
    private array $faults = [];

    /**
     * @var list<ZipEntry>
     */
    private array $entries = [];

    private function __construct() {}

    /**
     * The listing of the open zip.
     */
    public static function of(ZipArchive $zip): self
    {
        $listing = new self();

        if ($zip->numFiles > ArtifactLimits::ZIP_ENTRY_LIMIT) {
            $listing->refuseEntryCount($zip->numFiles);

            return $listing;
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $listing->add($zip, $index);
        }

        $count = count($listing->spellings);

        if ($count > ArtifactLimits::ZIP_ENTRY_LIMIT) {
            $listing->refuseEntryCount($count);
        }

        return $listing;
    }

    /**
     * What is wrong with the names and entries.
     *
     * @return list<SystemLine>
     */
    public function faults(): array
    {
        return $this->faults;
    }

    /**
     * The files, without the one folder that holds them all when the zip wraps them in one.
     *
     * @return list<ZipEntry>
     */
    public function entries(): array
    {
        $names = array_map(static fn (ZipEntry $entry): string => $entry->name, $this->entries);

        if ($names === [] || in_array(self::RULES, $names, true)) {
            return $this->entries;
        }

        $folder = Str::before($names[0], '/').'/';

        if (! array_all($names, static fn (string $name): bool => str_starts_with($name, $folder))) {
            return $this->entries;
        }

        return array_map(
            static fn (ZipEntry $entry): ZipEntry => $entry->named(substr($entry->name, strlen($folder))),
            $this->entries,
        );
    }

    /**
     * Takes one entry, or notes what is wrong with it.
     */
    private function add(ZipArchive $zip, int $index): void
    {
        $stat = $zip->statIndex($index, ZipArchive::FL_ENC_RAW);

        if ($stat === false) {
            $this->refuse('unreadable', (string) ($index + 1));

            return;
        }

        $name = $stat['name'];

        if (! mb_check_encoding($name, 'UTF-8')) {
            $this->refuse('unreadable', (string) ($index + 1));

            return;
        }

        if (preg_match(self::UNSAFE, $name) === 1) {
            $this->refuse('leads_outside', Str::limit($name, 120));

            return;
        }

        if ($stat['encryption_method'] !== ZipArchive::EM_NONE) {
            $this->refuse('locked', $name);

            return;
        }

        $mode = $this->modeOf($zip, $index);

        if ($mode === self::LINK) {
            $this->refuse('link', $name);

            return;
        }

        if (! in_array($mode, self::PLAIN, true)) {
            $this->refuse('not_plain', $name);

            return;
        }

        if (preg_match(self::SYSTEM_FILES, $name) === 1 || ! $this->isNewName($name)) {
            return;
        }

        if (! str_ends_with($name, '/')) {
            $this->entries[] = new ZipEntry($index, $name, $stat['size'], $stat['crc']);
        }
    }

    /**
     * Whether no other entry goes by the same name once capitals and accents are gone; notes it when one does.
     */
    private function isNewName(string $name): bool
    {
        $isFile = ! str_ends_with($name, '/');
        $path = '';

        foreach (explode('/', rtrim($name, '/')) as $segment) {
            $path = Option::fromValue($path)->isEmpty() ? $segment : "{$path}/{$segment}";
            $plain = Str::lower(Str::ascii($path));
            $spelled = $this->spellings[$plain] ??= $path;

            if ($spelled !== $path) {
                $this->refuse('same_name', "{$spelled} · {$path}");

                return false;
            }
        }

        if ($isFile && isset($this->files[$path])) {
            $this->refuse('same_name', $path);

            return false;
        }

        if ($isFile) {
            $this->files[$path] = true;
        }

        return true;
    }

    /**
     * The type bits of the entry as a machine with Unix files writes them; 0 when the zip gives none.
     */
    private function modeOf(ZipArchive $zip, int $index): int
    {
        $system = 0;
        $attributes = 0;

        $zip->getExternalAttributesIndex($index, $system, $attributes);

        return ($attributes >> 16) & self::TYPE_BITS;
    }

    /**
     * @param  int  $count
     * @return void
     */
    private function refuseEntryCount(int $count): void
    {
        $this->refuse('too_many_entries', __('artifacts.zip.at_most', [
            'count' => $count,
            'limit' => ArtifactLimits::ZIP_ENTRY_LIMIT,
        ]));
    }

    /**
     * Notes a fault, up to the most a zip is told of.
     */
    private function refuse(string $key, string $detail): void
    {
        if (count($this->faults) < ArtifactLimits::ZIP_FAULT_LIMIT) {
            $this->faults[] = SystemLine::of($key, $detail);
        }
    }
}
