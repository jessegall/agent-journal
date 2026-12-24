<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Integrations\Models\IntegrationProposal;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent proposes in short, and the buttons that review and deny it.
 */
#[TypeScript]
final class IntegrationProposalDecisionData extends JournalData
{
    /**
     * @param  string  $address
     * @param  string  $reason
     * @param  string  $facts  how many actions run at once, how many ask, and whether a key is needed
     * @param  Option<PageActionData>  $review  none for anyone but the user it waits for, and once it ended
     * @param  Option<PageActionData>  $refuse  none when review is
     */
    public function __construct(
        public readonly string $address,
        public readonly string $reason,
        public readonly string $facts,
        public readonly Option $review,
        public readonly Option $refuse,
    ) {}

    /**
     * The proposal as the one who looks at it may decide it.
     */
    public static function fromIntegrationProposal(IntegrationProposal $integrationProposal): self
    {
        $actions = IntegrationProposalActionsData::from($integrationProposal)->actions;

        return self::from([
            'address' => $integrationProposal->reading->destination,
            'reason' => $integrationProposal->reason,
            'facts' => self::factsOf($integrationProposal->reading),
            'review' => Option::fromArraysValue($actions, 0),
            'refuse' => Option::fromArraysValue($actions, 1),
        ]);
    }

    /**
     * The facts of the service on one line, without a part that counts nothing.
     */
    private static function factsOf(ServiceReadingData $reading): string
    {
        $atOnce = count(array_filter(
            $reading->actions,
            static fn (ReadActionData $action): bool => $action->runsAtOnce(),
        ));

        $asking = count($reading->actions) - $atOnce;

        return implode(' · ', array_filter([
            $atOnce > 0 ? __('integrations.proposal.count_at_once', ['count' => $atOnce]) : '',
            $asking > 0 ? trans_choice('integrations.proposal.count_asking', $asking) : '',
            $reading->signIns !== [] ? __('integrations.proposal.key_needed') : '',
        ]));
    }
}
