<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Commands\ReserveArtifactFile\ReserveArtifactFileCommand;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Data\TextEditData;
use Domain\Artifacts\Dto\HeldFile;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ArtifactType;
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

    /**
     * How an archive begins, by the pattern of its first bytes.
     */
    private const string ARCHIVE_START = '/\A(PK\x03\x04|PK\x05\x06|\x1F\x8B|7z\xBC\xAF|Rar!|\xFD7zXZ|BZh)/s';

    public function __construct(
        private ArtifactDisk $disk,
        private ArtifactUploadAccess $uploads,
        private JournalFilesystem $files,
        private CommandBus $commands,
        private UnnamedFileRemover $remover,
    ) {}

    /**
     * Writes each file beside the kept ones, without room taken; refused as a whole before anything is read when a name
     * or its content is not allowed.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @param  array<string, ArtifactFile>  $base  the files the edits change
     * @param  list<SentFileData>  $files
     * @return list<HeldUpload>
     */
    public function hold(Artifact $artifact, Actor $actor, array $base, array $files): array
    {
        self::assertAllowed($artifact->type, $files);
        self::assertChatFilesTaken($artifact, $files);

        $held = [];
        $bytes = 0;

        try {
            foreach ($files as $file) {
                $upload = $this->heldUpload($artifact->type, $actor, $file, $base);

                $held[] = $upload;

                $bytes += $upload->held->size;

                self::assertContent($upload->path, $upload->type, $upload->held);

                if ($bytes > ArtifactLimits::VERSION_BYTE_LIMIT) {
                    throw ArtifactRefused::versionTooLarge(ArtifactLimits::VERSION_BYTE_LIMIT);
                }
            }
        } catch (DomainRefusal $refusal) {
            $this->discard($held);

            throw $refusal;
        }

        return $held;
    }

    /**
     * Takes room for each held file and keeps it; a refusal gives back the room taken before it.
     *
     * @param  Artifact  $artifact
     * @param  list<HeldUpload>  $held
     * @return list<StagedFile>
     */
    public function reserve(Artifact $artifact, array $held): array
    {
        $staged = [];

        try {
            foreach ($held as $file) {
                $room = $this->commands->dispatch(new ReserveArtifactFileCommand(
                    $artifact->id,
                    $file->held->digest,
                    $file->held->size,
                    $file->type,
                    $file->uploadId,
                ));

                $this->disk->keep($file->held);

                $staged[] = new StagedFile($file->path, $file->held->digest, $room->id);
            }
        } catch (DomainRefusal $refusal) {
            $this->withdraw($staged);

            throw $refusal;
        }

        return $staged;
    }

    /**
     * Drops what was written of the files that were not kept.
     *
     * @param  list<HeldUpload>  $held
     */
    public function discard(array $held): void
    {
        foreach ($held as $file) {
            $this->disk->discard($file->held);
        }
    }

    /**
     * Gives back the room of files that reached no version, and removes the bytes nothing else goes by.
     *
     * @param  list<StagedFile>  $files
     */
    public function withdraw(array $files): void
    {
        if ($files === []) {
            return;
        }

        $fileIds = array_map(static fn (StagedFile $file): string => $file->fileId, $files);
        $digests = array_map(static fn (StagedFile $file): string => $file->digest, $files);

        $this->commands->dispatch(new RemoveArtifactFilesCommand($fileIds));

        $this->remover->remove(array_values(array_unique($digests)));
    }

    /**
     * The file written beside the kept ones.
     *
     * @param  ArtifactType  $artifact
     * @param  Actor  $actor
     * @param  SentFileData  $file
     * @param  array<string, ArtifactFile>  $base
     * @return HeldUpload
     */
    private function heldUpload(ArtifactType $artifact, Actor $actor, SentFileData $file, array $base): HeldUpload
    {
        $type = ArtifactFileType::ofName($file->path, $artifact)->getOrThrow(ArtifactRefused::name($file->path));

        return new HeldUpload($file->path, $type, $this->write($actor, $file, $type, $base), $file->upload);
    }

    /**
     * Refuses the first file of a chat when the artifact takes none.
     *
     * @param  Artifact  $artifact
     * @param  list<SentFileData>  $files
     */
    private static function assertChatFilesTaken(Artifact $artifact, array $files): void
    {
        $ofChat = array_find($files, static fn (SentFileData $file): bool => self::isGiven($file->upload));

        if ($ofChat !== null) {
            $artifact->assertTakesChatFile($ofChat->path);
        }
    }

    /**
     * Writes the content of the file.
     *
     * @param  Actor  $actor
     * @param  SentFileData  $file
     * @param  ArtifactFileType  $type
     * @param  array<string, ArtifactFile>  $base
     * @return HeldFile
     */
    private function write(Actor $actor, SentFileData $file, ArtifactFileType $type, array $base): HeldFile
    {
        $source = $this->sourceOf($actor, $file, $base);

        try {
            return $this->disk->hold($source, $type->byteLimit(), $file->path);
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
     * Refuses a picture, a font that is no WOFF2 font, and an archive in a design system.
     */
    public static function assertContent(string $path, ArtifactFileType $type, HeldFile $held): void
    {
        if ($type->isOfSystemAlone() && preg_match(self::ARCHIVE_START, $held->start) === 1) {
            throw ArtifactRefused::archive($path);
        }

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
     * @param  ArtifactType  $artifact
     * @param  list<SentFileData>  $files
     */
    private static function assertAllowed(ArtifactType $artifact, array $files): void
    {
        $named = [];
        $bytes = 0;

        if (count($files) > ArtifactLimits::FILE_LIMIT) {
            throw ArtifactRefused::tooManyFiles(ArtifactLimits::FILE_LIMIT);
        }

        foreach ($files as $file) {
            self::assertName($artifact, $file->path);

            if (array_key_exists($file->path, $named)) {
                throw ArtifactRefused::twice($file->path);
            }

            if (count(array_filter([$file->text, $file->edits, $file->upload], self::isGiven(...))) !== 1) {
                throw ArtifactRefused::oneContent($file->path);
            }

            if (count($file->edits->getOrElse([])) > ArtifactLimits::EDIT_LIMIT) {
                throw ArtifactRefused::tooManyEdits($file->path, ArtifactLimits::EDIT_LIMIT);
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
    private static function assertName(ArtifactType $artifact, string $path): void
    {
        if (str_starts_with($path, ArtifactFileType::PICTURES)) {
            throw ArtifactRefused::picture($path);
        }

        if (ArtifactFileType::ofName($path, $artifact)->isEmpty()) {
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
