<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\MessageExtensionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The comments on the messages of a chat, over the words they are about.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class MessageCommentsData extends MessageExtensionData
{
    /**
     * The component that draws the comments on one message.
     */
    private const string COMPONENT = 'components/chat/MessageComments';

    public function __construct(
        PageComponentData $component,
        public readonly string $title,
        public readonly CommentPanelData $comments,
    ) {
        parent::__construct($component);
    }

    /**
     * The comments, with where a new one is sent.
     */
    public static function ofPanel(CommentPanelData $comments): self
    {
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        return new self($component, __('comments.reader_extension.section'), $comments);
    }
}
