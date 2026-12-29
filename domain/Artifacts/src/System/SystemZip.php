<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Artifacts\Dto\HeldFile;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\ArtifactStaging;
use Illuminate\Support\Number;
use ZipArchive;

/**
 * Reads the zip of a design system, a file from a stranger: each file is counted while it is read and held under a name
 * of the journal's own, never under the one the zip gives.
 */
final readonly class SystemZip
{
    private const string SCRIPT = '/\.(js|mjs|cjs|ts)\z/i';

    private const string ARCHIVE = '/\.(zip|tar|gz|tgz|bz2|xz|7z|rar)\z/i';

    private const string PICTURE = '/\.(png|jpe?g|gif|webp|avif|ico|bmp)\z/i';

    /**
     * The widest a design system's name is kept.
     */
    private const int NAME_WIDTH = 200;

    public function __construct(
        private ArtifactDisk $disk,
        private JournalFilesystem $files,
        private SystemContent $content,
        private RulesText $rules,
        private Settings $settings,
    ) {}

    /**
     * What the zip at the path holds; its files are held only when nothing is wrong with it.
     */
    public function read(string $path): SystemIntake
    {
        if ($this->files->size($path) > ArtifactLimits::ZIP_BYTE_LIMIT) {
            return new SystemIntake([
                SystemLine::of('too_large_zip', Number::fileSize(ArtifactLimits::ZIP_BYTE_LIMIT)),
            ]);
        }

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return new SystemIntake([SystemLine::of('not_a_zip', basename($path))]);
        }

        try {
            return $this->intakeOf($zip);
        } finally {
            $zip->close();
        }
    }

    /**
     * Drops the held files of an intake that is not published.
     */
    public function discard(SystemIntake $intake): void
    {
        foreach ($intake->files as $file) {
            $this->disk->discard($file->held);
        }
    }

    /**
     * Reads every file the listing lets be read.
     */
    private function intakeOf(ZipArchive $zip): SystemIntake
    {
        $listing = ZipListing::of($zip);

        if ($listing->faults() !== []) {
            return new SystemIntake($listing->faults());
        }

        $unpacked = array_sum(array_map(static fn (ZipEntry $entry): int => $entry->size, $listing->entries()));

        $needed = min($unpacked, ArtifactLimits::VERSION_BYTE_LIMIT) + $this->disk->bytesHeldOfZips();

        if (! ArtifactFile::hasRoomFor($needed, $this->settings)) {
            return new SystemIntake([SystemLine::of('no_room', __('artifacts.zip.no_room_detail'))]);
        }

        $reading = new ZipReading(count($listing->entries()));

        foreach ($listing->entries() as $entry) {
            $this->take($zip, $entry, $reading);

            if ($reading->isFull) {
                break;
            }
        }

        $intake = $this->judge($reading);

        if (! $intake->isTaken()) {
            $this->discard($intake);

            return new SystemIntake(
                $intake->faults,
                $intake->leftOut,
                $intake->good,
                count: $intake->count,
                name: $intake->name,
            );
        }

        return $intake;
    }

    /**
     * Holds one file, leaves it out, or notes what is wrong with it.
     */
    private function take(ZipArchive $zip, ZipEntry $entry, ZipReading $reading): void
    {
        if (preg_match(self::SCRIPT, $entry->name) === 1) {
            $reading->leftOut[] = SystemLine::of('script', $entry->name, new Some(__('artifacts.zip.not_run')));

            return;
        }

        $type = ArtifactFileType::ofName($entry->name, ArtifactType::System);

        if ($type->isEmpty()) {
            $reading->refuse($this->unknownLine($entry));

            return;
        }

        if ($this->isTooLargeForItsType($type->get(), $entry, $reading)) {
            return;
        }

        foreach ($this->held($zip, $entry, $type->get(), $reading) as $held) {
            $reading->files[$entry->name] = new HeldUpload($entry->name, $type->get(), $held);

            try {
                ArtifactStaging::assertContent($entry->name, $type->get(), $held);
            } catch (DomainRefusal $refusal) {
                $reading->refuse(SystemLine::of('refused', $refusal->getMessage()));
            }
        }
    }

    /**
     * Notes a stylesheet or values that are larger than their type allows, before anything is held.
     */
    private function isTooLargeForItsType(ArtifactFileType $type, ZipEntry $entry, ZipReading $reading): bool
    {
        if ($entry->size <= $type->byteLimit() || $type->byteLimit() === ArtifactLimits::FILE_BYTE_LIMIT) {
            return false;
        }

        $this->refuseTypeSize($type, $entry->name, $reading);

        return true;
    }

    /**
     * Notes a stylesheet or values that hold more than their type allows.
     */
    private function refuseTypeSize(ArtifactFileType $type, string $name, ZipReading $reading): void
    {
        $reading->oversized[$name] = true;

        $key = $type->is(ArtifactFileType::Bundle) ? 'bundle_too_large' : 'tokens_too_large';

        $detail = __("artifacts.zip.{$key}_detail", [
            'name' => $name,
            'size' => Number::fileSize($type->byteLimit()),
        ]);

        $reading->refuse(SystemLine::of($key, $detail));
    }

    /**
     * The file written beside the kept ones; none for one that is too large or cannot be read.
     *
     * @param  ZipArchive  $zip
     * @param  ZipEntry  $entry
     * @param  ArtifactFileType  $type
     * @param  ZipReading  $reading
     * @return Option<HeldFile>
     */
    private function held(ZipArchive $zip, ZipEntry $entry, ArtifactFileType $type, ZipReading $reading): Option
    {
        $room = ArtifactLimits::VERSION_BYTE_LIMIT - $reading->bytes;
        $limit = min($type->byteLimit(), $room);
        $source = $zip->getStreamIndex($entry->index);

        if ($source === false) {
            $reading->refuse(SystemLine::of('unreadable', $entry->name));

            return new None();
        }

        try {
            $held = $this->disk->holdOfZip($source, $limit, $entry->name);
        } catch (ArtifactRefused) {
            if ($limit === $type->byteLimit() && $limit < ArtifactLimits::FILE_BYTE_LIMIT) {
                $this->refuseTypeSize($type, $entry->name, $reading);
            } else {
                $this->refuseSize($entry, $limit, $reading);
            }

            return new None();
        } finally {
            fclose($source);
        }

        $reading->bytes += $held->size;

        if ($held->size !== $entry->size || (int) hexdec((string) $this->files->hash($held->path, 'crc32b')) !== $entry->sum) {
            $this->disk->discard($held);

            $reading->refuse(SystemLine::of('wrong_size', $entry->name));

            return new None();
        }

        return new Some($held);
    }

    /**
     * Notes a file that holds more than one may, or that all files together do.
     */
    private function refuseSize(ZipEntry $entry, int $limit, ZipReading $reading): void
    {
        if ($limit < ArtifactLimits::FILE_BYTE_LIMIT) {
            $reading->isFull = true;

            $reading->refuse(SystemLine::of('too_large_unpacked', Number::fileSize(ArtifactLimits::VERSION_BYTE_LIMIT)));

            return;
        }

        $reading->refuse($this->tooLargeLine($entry));
    }

    /**
     * The line of a file a design system does not take.
     */
    private function unknownLine(ZipEntry $entry): SystemLine
    {
        if ($entry->size > ArtifactLimits::FILE_BYTE_LIMIT) {
            return $this->tooLargeLine($entry);
        }

        $key = match (true) {
            preg_match(self::ARCHIVE, $entry->name) === 1 => 'nested_archive',
            preg_match(self::PICTURE, $entry->name) === 1 => 'picture',
            default => 'not_taken',
        };

        return SystemLine::of($key, $entry->name);
    }

    /**
     * The line of a file that is too large.
     */
    private function tooLargeLine(ZipEntry $entry): SystemLine
    {
        return SystemLine::of('file_too_large', __('artifacts.zip.size_of', [
            'name' => $entry->name,
            'size' => Number::fileSize($entry->size),
            'limit' => Number::fileSize(ArtifactLimits::FILE_BYTE_LIMIT),
        ]));
    }

    /**
     * Whether a stylesheet was refused for its size, so none is missing.
     */
    private function isBundleRefused(ZipReading $reading): bool
    {
        return isset($reading->oversized['bundle.css']) || isset($reading->oversized['components/bundle.css']);
    }

    /**
     * Adds what is missing and what is good once every file is read.
     */
    private function judge(ZipReading $reading): SystemIntake
    {
        $good = [];
        $name = new None();
        $rules = $reading->files['README.md'] ?? null;
        $tokens = $reading->files['tokens.json'] ?? null;

        $sheets = array_values(array_filter(
            $reading->files,
            static fn (HeldUpload $file): bool => $file->type->is(ArtifactFileType::Bundle),
        ));

        if ($rules === null) {
            $reading->refuse(SystemLine::of('no_rules', __('artifacts.zip.at_the_top')));
        } else {
            $text = $this->disk->readHeld($rules->held);

            foreach ($this->rules->faultIn($text) as $fault) {
                $detail = __("artifacts.zip.rules_{$fault->value}_detail", [
                    'size' => Number::fileSize(RulesText::BYTE_LIMIT),
                    'lines' => RulesText::LINE_LIMIT,
                ]);

                $reading->refuse(SystemLine::of("rules_{$fault->value}", $detail));
            }

            $count = $this->content->ruleCount($text);

            $good[] = SystemLine::of('rules', trans_choice('artifacts.zip.rules_detail', $count, ['count' => $count]));
        }

        if ($sheets === [] && ! $this->isBundleRefused($reading)) {
            $reading->refuse(SystemLine::of('no_bundle', __('artifacts.zip.beside_rules')));
        } elseif (count($sheets) > 1) {
            $reading->refuse(SystemLine::of('two_bundles', __('artifacts.zip.both_bundles')));
        } elseif ($sheets !== []) {
            $size = Number::fileSize($sheets[0]->held->size);

            $good[] = SystemLine::of('bundle', __('artifacts.zip.bundle_detail', ['size' => $size]));

            $pieces = $this->content->piecesOf($this->disk->readHeld($sheets[0]->held));

            if ($pieces->isEmpty()) {
                $reading->refuse(SystemLine::of('bundle_too_complex', $sheets[0]->path));
            }

            foreach ($pieces->map($this->content->outsideHosts(...))->getOrElse([]) as $host) {
                $reading->leftOut[] = SystemLine::of('outside_font', $host, new Some(__('artifacts.zip.not_loaded')));
            }
        }

        if ($tokens === null && ! isset($reading->oversized['tokens.json'])) {
            $reading->refuse(SystemLine::of('no_tokens', __('artifacts.zip.beside_rules')));
        } elseif ($tokens !== null) {
            $json = $this->disk->readHeld($tokens->held);

            foreach (SystemTokens::faultIn($json) as $fault) {
                $detail = __("artifacts.zip.tokens_{$fault->value}_detail", [
                    'size' => Number::fileSize(SystemTokens::BYTE_LIMIT),
                    'groups' => SystemTokens::GROUPS_LIMIT,
                    'themes' => SystemTokens::THEME_LIMIT,
                ]);

                $reading->refuse(SystemLine::of("tokens_{$fault->value}", $detail));
            }

            $read = SystemTokens::read($json);

            if ($read->isEmpty() && SystemTokens::faultIn($json)->isEmpty()) {
                $reading->refuse(SystemLine::of('bad_tokens', 'tokens.json'));
            }

            foreach ($read as $values) {
                $good = [...$good, ...$this->tokenLines($values)];

                $name = Option::fromValue(json_decode($json, true)['name'] ?? null)
                    ->filter(is_string(...))
                    ->map($this->shortenedName(...));
            }
        }

        $components = count($this->content->componentsOf(array_keys($reading->files)));

        $good[] = SystemLine::of('components', (string) $components);

        if (count($reading->files) > ArtifactLimits::FILE_LIMIT) {
            $reading->refuse(SystemLine::of('too_many_files', __('artifacts.zip.at_most', [
                'count' => count($reading->files),
                'limit' => ArtifactLimits::FILE_LIMIT,
            ])));
        }

        return new SystemIntake(
            $reading->faults,
            $reading->leftOut,
            $good,
            array_values($reading->files),
            $reading->count,
            $name,
        );
    }

    /**
     * What is good about the values.
     *
     * @param  SystemTokens  $tokens
     * @return list<SystemLine>
     */
    private function tokenLines(SystemTokens $tokens): array
    {
        $fonts = $tokens->fontCount();
        $sizes = $tokens->textSizeCount();

        $type = trans_choice('artifacts.zip.fonts', $fonts, ['count' => $fonts])
            .', '.trans_choice('artifacts.zip.sizes', $sizes, ['count' => $sizes]);

        return [SystemLine::of('colours', (string) count($tokens->colours())), SystemLine::of('type', $type)];
    }

    /**
     * The name of a design system, cut to the width it is kept at.
     */
    private function shortenedName(string $name): string
    {
        if (mb_strwidth($name) <= self::NAME_WIDTH) {
            return $name;
        }

        return rtrim(mb_strimwidth($name, 0, self::NAME_WIDTH));
    }
}
