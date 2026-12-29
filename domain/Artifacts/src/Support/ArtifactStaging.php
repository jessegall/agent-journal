<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Commands\ReserveArtifactFile\ReserveArtifactFileCommand;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Data\TextEditData;
use Domain\Artifacts\Dto\HeldFile;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Illuminate\Support\Str;

/**
 * Keeps the bytes of the files of a publish before its version is made, with room taken for each.
 */
final readonly class ArtifactStaging
{
    /**
     * How a picture begins, by the pattern of its first bytes.
     */
    private const string PICTURE_START = '/\A(\x89PNG|\xFF\xD8\xFF|GIF8|RIFF....WEBP)/s';

    private const string FONT_START = 'wOF2';

    private const string PICTURE_TYPE = 'image/';

    public function __construct(
        private ArtifactDisk $disk,
        private ArtifactUploadAccess $uploads,
        private JournalFilesystem $files,
        private CommandBus $commands,
    ) {}

    /**
     * Keeps each file; refused as a whole before anything is read when a name or its content is not allowed.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @param  int  $basedOn  the version whose files the edits change
     * @param  list<SentFileData>  $files
     * @return list<StagedFile>
     */
    public function stage(Artifact $artifact, Actor $actor, int $basedOn, array $files): array
    {
        self::assertAllowed($files);

        $base = $artifact->filesAt($basedOn)->all();
        $staged = [];
        $bytes = 0;

        foreach ($files as $file) {
            $held = $this->hold($actor, $file, $base);
            $bytes += $held->size;

            $staged[] = $this->reserve($artifact, $file, $held, $bytes);
        }

        return $staged;
    }

    /**
     * Writes the content of the file beside the kept ones.
     *
     * @param  Actor  $actor
     * @param  SentFileData  $file
     * @param  array<string, ArtifactFile>  $base
     * @return HeldFile
     */
    private function hold(Actor $actor, SentFileData $file, array $base): HeldFile
    {
        $source = $this->sourceOf($actor, $file, $base);

        try {
            return $this->disk->hold($source, ArtifactLimits::FILE_BYTE_LIMIT, $file->path);
        } finally {
            fclose($source);
        }
    }

    /**
     * The content of the file, opened to be read from its start.
     *
     * @param  Actor  $actor
     * @param  SentFileData  $file
     * @param  array<string, ArtifactFile>  $base
     * @return resource
     */
    private function sourceOf(Actor $actor, SentFileData $file, array $base)
    {
        foreach ($file->upload as $uploadId) {
            $upload = $this->uploads->uploadFor($actor, $uploadId, $file->path);

            if (Str::startsWith($upload->mimeType, self::PICTURE_TYPE)) {
                throw ArtifactRefused::picture($file->path);
            }

            return $upload->openStored()->getOrThrow(ArtifactRefused::uploadMissing($file->path));
        }

        $text = $file->text->getOrCall(fn (): string => $this->edited($file, $base));

        return $this->files->openText($text);
    }

    /**
     * The file of the version before with each old piece replaced, where it stands exactly once.
     *
     * @param  SentFileData  $file
     * @param  array<string, ArtifactFile>  $base
     * @return string
     */
    private function edited(SentFileData $file, array $base): string
    {
        $before = $base[$file->path] ?? throw ArtifactRefused::fileMissing($file->path);
        $content = $this->disk->read($before->digest);

        foreach ($file->edits->getOrElse([]) as $edit) {
            $found = substr_count($content, $edit->old);

            if ($found !== 1) {
                throw ArtifactRefused::oldWords($file->path, $found);
            }

            $content = str_replace($edit->old, $edit->new, $content);
        }

        return $content;
    }

    /**
     * Takes room for a held file and keeps it; a file that is refused is dropped.
     */
    private function reserve(Artifact $artifact, SentFileData $file, HeldFile $held, int $bytes): StagedFile
    {
        $type = ArtifactFileType::ofName($file->path)->getOrThrow(ArtifactRefused::name($file->path));
        $isKept = false;

        try {
            self::assertContent($file->path, $type, $held);

            if ($bytes > ArtifactLimits::VERSION_BYTE_LIMIT) {
                throw ArtifactRefused::versionTooLarge(ArtifactLimits::VERSION_BYTE_LIMIT);
            }

            $this->commands->dispatch(new ReserveArtifactFileCommand(
                $artifact->id,
                $held->digest,
                $held->size,
                $type,
                $file->upload,
            ));

            $this->disk->keep($held);

            $isKept = true;
        } finally {
            if (! $isKept) {
                $this->disk->discard($held);
            }
        }

        return new StagedFile($file->path, $held->digest);
    }

    /**
     * Refuses a picture, and a font that is no WOFF2 font.
     */
    private static function assertContent(string $path, ArtifactFileType $type, HeldFile $held): void
    {
        if (preg_match(self::PICTURE_START, $held->start) === 1) {
            throw ArtifactRefused::picture($path);
        }

        if ($type->is(ArtifactFileType::Font) && ! str_starts_with($held->start, self::FONT_START)) {
            throw ArtifactRefused::font($path);
        }
    }

    /**
     * Refuses names an artifact does not take, a name twice, other than one content for a file, and too much text.
     *
     * @param  list<SentFileData>  $files
     */
    private static function assertAllowed(array $files): void
    {
        $named = [];
        $bytes = 0;

        if (count($files) > ArtifactLimits::FILE_LIMIT) {
            throw ArtifactRefused::tooManyFiles(ArtifactLimits::FILE_LIMIT);
        }

        foreach ($files as $file) {
            self::assertName($file->path);

            if (array_key_exists($file->path, $named)) {
                throw ArtifactRefused::twice($file->path);
            }

            if (count(array_filter([$file->text, $file->edits, $file->upload], self::isGiven(...))) !== 1) {
                throw ArtifactRefused::oneContent($file->path);
            }

            $named[$file->path] = true;

            $bytes += self::textBytesOf($file);
        }

        if ($bytes > ArtifactLimits::CALL_BYTE_LIMIT) {
            throw ArtifactRefused::callTooLarge(ArtifactLimits::CALL_BYTE_LIMIT);
        }
    }

    /**
     * Refuses the name of a picture, and any other name an artifact does not take.
     */
    private static function assertName(string $path): void
    {
        if (str_starts_with($path, ArtifactFileType::PICTURES)) {
            throw ArtifactRefused::picture($path);
        }

        if (ArtifactFileType::ofName($path)->isEmpty()) {
            throw ArtifactRefused::name($path);
        }
    }

    /**
     * Whether the content is given.
     *
     * @param  Option<mixed>  $content
     * @return bool
     */
    private static function isGiven(Option $content = new None()): bool
    {
        return $content instanceof Some;
    }

    /**
     * How many bytes of text the call itself carries for the file.
     */
    private static function textBytesOf(SentFileData $file): int
    {
        $edits = array_map(
            static fn (TextEditData $edit): int => strlen($edit->old) + strlen($edit->new),
            $file->edits->getOrElse([]),
        );

        return $file->text->map(strlen(...))->getOrElse(0) + array_sum($edits);
    }
}
