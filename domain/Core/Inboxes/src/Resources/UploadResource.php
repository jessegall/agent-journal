<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Utils\ShownFileHeaderBuilder;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An upload as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class UploadResource extends JournalResource implements UploadContract
{
    private const string PDF_MIME_TYPE = 'application/pdf';

    /**
     * The start of the MIME type of a file that is text.
     */
    private const string TEXT_MIME_PREFIX = 'text/';

    /**
     * The MIME types of files that are text though their type does not say so.
     */
    private const array TEXT_MIME_TYPES = ['application/json', 'application/xml', 'application/x-yaml'];

    /**
     * The most bytes of a text file read whole.
     */
    private const int READABLE_SIZE_LIMIT = 100_000;

    /**
     * The largest image or sound, in bytes, an agent is given whole.
     */
    private const int MEDIA_SIZE_LIMIT = 5_000_000;

    /**
     * What the MIME type of an image or a sound starts with.
     */
    private const array MEDIA_MIME_PREFIXES = [Upload::IMAGE_MIME_PREFIX, 'audio/'];

    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  Option<string>  $messageId
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $mimeType
     * @param  int  $size
     * @param  string  $storedPath
     * @param  Carbon  $createdAt
     * @param  Option<MessageResource>  $message
     * @param  Option<InboxResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly Option $messageId,
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly string $storedPath,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $message,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $root,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extension(): string
    {
        $extension = pathinfo($this->name, PATHINFO_EXTENSION);

        return mb_strtolower($extension);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerPath(): string
    {
        return Upload::containerPathOf($this->storedPath);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isShared(): bool
    {
        return str_starts_with($this->storedPath, Upload::SHARED_FOLDER.'/');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isStored(): bool
    {
        return Upload::disk()->exists($this->storedPath);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isText(): bool
    {
        $hasTextType = str_starts_with($this->mimeType, self::TEXT_MIME_PREFIX);

        return $hasTextType || in_array($this->mimeType, self::TEXT_MIME_TYPES, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isImage(): bool
    {
        return str_starts_with($this->mimeType, Upload::IMAGE_MIME_PREFIX);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isPdf(): bool
    {
        return $this->mimeType === self::PDF_MIME_TYPE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readableText(): Option
    {
        if (! $this->isReadableWhole()) {
            return None::create();
        }

        return Option::fromValue(Upload::disk()->get($this->storedPath));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textStart(int $bytes): Option
    {
        if (! $this->isReadable()) {
            return None::create();
        }

        return $this->startOfStoredFile($bytes);
    }

    /**
     * The bytes of an image or a sound small enough to give an agent whole; none for any other file.
     *
     * @return Option<string>
     */
    public function mediaContent(): Option
    {
        $isSmall = $this->size <= self::MEDIA_SIZE_LIMIT;

        if (! $this->isGiven($isSmall)) {
            return None::create();
        }

        return Option::fromValue(Upload::disk()->get($this->storedPath));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openStored(): Option
    {
        if (! $this->isStored()) {
            return None::create();
        }

        $stream = Upload::disk()->readStream($this->storedPath);

        return Option::when(is_resource($stream), $stream);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function show(): StreamedResponse
    {
        if (! $this->isShownInline()) {
            return $this->download();
        }

        $headers = ShownFileHeaderBuilder::of($this->mimeType);

        return Upload::disk()->response($this->storedPath, $this->name, $headers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function download(): StreamedResponse
    {
        return Upload::disk()->download($this->storedPath, $this->name);
    }

    /**
     * Whether an agent can be given the file itself.
     */
    private function isSmall(): bool
    {
        return $this->size <= self::READABLE_SIZE_LIMIT;
    }

    /**
     * Whether an agent is given the file itself, as a picture or a PDF.
     */
    private function isGiven(bool $isSmall): bool
    {
        return $isSmall && $this->isMedia() && $this->isStored();
    }

    /**
     * Whether it is of a type an agent can look at.
     */
    private function isMedia(): bool
    {
        return Str::startsWith($this->mimeType, self::MEDIA_MIME_PREFIXES);
    }

    /**
     * Whether its text can be read here.
     */
    private function isReadable(): bool
    {
        return $this->isText() && $this->isStored();
    }

    /**
     * Whether it is a stored text file small enough to read whole.
     */
    private function isReadableWhole(): bool
    {
        return $this->isReadable() && $this->isSmall();
    }

    /**
     * Whether the browser shows it itself.
     */
    private function isShownInline(): bool
    {
        return $this->isImage() || $this->isPdf();
    }

    /**
     * The first bytes of the stored file as text, or none when it cannot be read.
     *
     * @param  positive-int  $bytes
     * @return Option<string>
     */
    private function startOfStoredFile(int $bytes): Option
    {
        $stream = Upload::disk()->readStream($this->storedPath);

        if (! is_resource($stream)) {
            return None::create();
        }

        $start = fread($stream, $bytes);

        fclose($stream);

        if ($start === false) {
            return None::create();
        }

        return new Some(mb_scrub($start));
    }
}
