<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A message as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MessageResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $body
     * @param  Option<string>  $repliesToMessageId
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $body,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $repliesToMessageId,
    ) {}

    /**
     * The notice that says the message is sent.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('inboxes.message_resource.action_notice', ['number' => $this->number]);
    }
}
