<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actions of a proposed integration that agents do at once, or those that wait for the user first.
 */
#[TypeScript]
final class ProposedActionGroupData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ProposedActionData>  $actions
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ProposedActionData::class)]
        public readonly array $actions,
    ) {}

    /**
     * Both groups of the draft, without one that is empty.
     *
     * @param  ServiceDraftData  $draft
     * @return list<self>
     */
    public static function ofDraft(ServiceDraftData $draft): array
    {
        $choice = $draft->choice();
        $atOnce = [];
        $asking = [];

        foreach ($draft->reading->actions as $action) {
            $shown = ProposedActionData::of($action, $choice);

            if ($action->runsAtOnce()) {
                $atOnce[] = $shown;
            } else {
                $asking[] = $shown;
            }
        }

        $groups = [
            new self(__('integrations.proposal_review.at_once'), $atOnce),
            new self(__('integrations.proposal_review.asks_you'), $asking),
        ];

        return array_values(array_filter($groups, static fn (self $group): bool => $group->actions !== []));
    }
}
