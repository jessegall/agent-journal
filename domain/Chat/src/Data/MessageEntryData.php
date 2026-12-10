<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Messages\Resources\UploadResource;
use Domain\Chat\Enums\DeliveryStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message as its chat entry shows it: its number in the inbox, its body, the message it answers, whether the viewer
 * read it, how far it got to the other members with why its delivery failed, the driver its agent wrote it on, and
 * the files it carries.
 *
 * @deprecated
 */
#[TypeScript]
final class MessageEntryData extends Data
{
    /**
     * @param  string  $bodyHtml  The text as safe HTML, as an agent's reply is drawn: its Markdown rendered, nothing in
     *                            it run.
     * @param  string|null  $driverKey  The driver the writing agent ran on when it wrote; none for a user, or for a
     *                                  message from before it was kept.
     * @param  list<UploadResource>  $attachments
     * @param  MessageTargetData|Optional  $target  The message this one answers; left out when it answers none.
     * @param  RecordMenuTargetData|Optional  $contextMenu  The context menu a right click on the message opens; none on
     *                                                      a message that has no menu.
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $body,
        public readonly string $bodyHtml,
        public readonly bool $isReadByViewer,
        public readonly DeliveryStatus $delivery,
        public readonly string|null $deliveryFailure,
        public readonly string|null $driverKey,
        #[DataCollectionOf(UploadResource::class)]
        public readonly array $attachments = [],
        public readonly MessageTargetData|Optional $target = new Optional(),
        public readonly RecordMenuTargetData|Optional $contextMenu = new Optional(),
    ) {}
}
