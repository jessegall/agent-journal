<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\UploadFilters;
use Domain\Questions\Contracts\ShownRecordSource;
use Domain\Questions\Dto\ShownRecord;
use Domain\Questions\Enums\ShownType;
use Domain\Questions\Exceptions\QuestionRefused;
use Override;

/**
 * Lets a file given in a chat be shown: a picture in the card, any other file as a line.
 */
final readonly class ShownUploadSource implements ShownRecordSource
{
    /**
     * The most bytes of a picture a question shows.
     */
    private const int PICTURE_SIZE_LIMIT = 10_485_760;

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The type of record it shows.
     */
    #[Override]
    public function type(): string
    {
        return 'upload';
    }

    /**
     * The file the actor may read, as a question shows it.
     */
    #[Override]
    public function shownTo(string $id, Actor $actor): Option
    {
        return $this->inboxes->findUploadById($id)
            ->filter($this->isReadBy(?, $actor))
            ->map($this->shownOf(...));
    }

    /**
     * The files still there; the question sends each itself.
     */
    #[Override]
    public function addressesOf(array $ids): array
    {
        $found = $this->inboxes->findUploads(UploadFilters::all()->only($ids));

        return array_map(static fn (): Option => new None(), $found->all());
    }

    /**
     * Whether the actor reads the chat the file was given in.
     */
    private function isReadBy(UploadContract $upload, Actor $actor): bool
    {
        return $this->inboxes->exists(InboxFilters::visibleTo($actor)->only($upload->inboxId));
    }

    /**
     * The file as a question shows it.
     */
    private function shownOf(UploadContract $upload): ShownRecord
    {
        if (! $upload->isImage()) {
            return new ShownRecord(ShownType::File);
        }

        if ($upload->size > self::PICTURE_SIZE_LIMIT) {
            throw QuestionRefused::pictureTooLarge($upload->name);
        }

        foreach ($upload->openStored() as $stream) {
            $size = getimagesizefromstring((string) stream_get_contents($stream));

            fclose($stream);

            if ($size !== false) {
                return new ShownRecord(ShownType::Picture, new Some($size[0]), new Some($size[1]));
            }
        }

        return new ShownRecord(ShownType::Picture);
    }
}
