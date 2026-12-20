<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use Domain\Integrations\Data\Builders\ServiceReviewFormDataBuilder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last look at a service before it is saved: its name, the address every request goes to, and which actions are
 * ticked at first.
 */
#[Buildable]
#[TypeScript]
final class ServiceReviewFormData extends JournalData
{
    use ServiceReviewFormDataBuilder;

    /**
     * A service with at most this many actions starts with all of them ticked.
     */
    private const int ALL_TICKED_LIMIT = 25;

    public function __construct(
        public readonly string $nameLabel,
        public readonly string $name,
        public readonly string $addressLabel,
        public readonly string $address,
        public readonly ActionChoiceData $chosen,
        public readonly string $searchLabel,
        public readonly string $allLabel,
        public readonly string $noneLabel,
        public readonly string $note,
        public readonly string $submit,
        public readonly string $saveHref,
    ) {}

    /**
     * The form of the draft.
     */
    public static function fromServiceDraft(ServiceDraftData $draft): self
    {
        $isShort = count($draft->reading->actions) <= self::ALL_TICKED_LIMIT;
        $chosen = ActionChoiceData::from(['isAll' => $isShort]);

        return self::builder()
            ->nameLabel(__('integrations.review.name'))
            ->name($draft->reading->name)
            ->addressLabel(__('integrations.review.address'))
            ->address($draft->reading->destination)
            ->chosen($chosen)
            ->searchLabel(__('integrations.review.search'))
            ->allLabel(__('integrations.review.all'))
            ->noneLabel(__('integrations.review.none'))
            ->note(__('integrations.review.note'))
            ->submit(__('integrations.review.submit'))
            ->saveHref(route('integrations.services.save', $draft->id))
            ->build();
    }
}
