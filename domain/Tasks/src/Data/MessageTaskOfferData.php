<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\WordsOfferData;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the button beside chosen words of a message needs to make a task of them.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class MessageTaskOfferData extends WordsOfferData
{
    public function __construct(PageComponentData $component, public readonly DialogReferenceData $dialog)
    {
        parent::__construct($component);
    }

    /**
     * The offer with the dialog it opens.
     */
    public static function withDialog(): self
    {
        $component = PageComponentData::ofPage(self::class, 'components/words/MessageTaskOffer');

        return new self($component, DialogReferenceData::to(NewTaskDialog::class));
    }
}
