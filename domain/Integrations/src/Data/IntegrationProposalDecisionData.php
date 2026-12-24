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
     * @param  string  $facts  how many actions run at once, how many ask and whether a key is needed, or what was not read
     *                         yet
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
            'facts' => implode(' · ', self::factsOf($integrationProposal)),
            'review' => Option::fromArraysValue($actions, 0),
            'refuse' => Option::fromArraysValue($actions, 1),
        ]);
    }

    /**
     * What the user has to know before the review, without anything that counts nothing.
     *
     * @param  IntegrationProposal  $proposal
     * @return list<string>
     */
    private static function factsOf(IntegrationProposal $proposal): array
    {
        if ($proposal->reading->isUnread()) {
            $source = $proposal->reading->source->value;

            return [__("integrations.proposal.source.{$source}"), __('integrations.proposal.not_read')];
        }

        $facts = self::serviceFactsOf($proposal->reading);

        foreach ($proposal->replacedDefinition() as $replaced) {
            $facts = self::changeFactsOf($proposal, $replaced);
        }

        if ($proposal->needsKey()) {
            $facts[] = __('integrations.proposal.key_needed');
        }

        return $facts;
    }

    /**
     * How many actions of a new integration run at once, and how many wait for the user.
     *
     * @param  ServiceReadingData  $reading
     * @return list<string>
     */
    private static function serviceFactsOf(ServiceReadingData $reading): array
    {
        $facts = [];

        $atOnce = count(array_filter(
            $reading->actions,
            static fn (ReadActionData $action): bool => $action->runsAtOnce(),
        ));

        $asking = count($reading->actions) - $atOnce;

        if ($atOnce > 0) {
            $facts[] = __('integrations.proposal.count_at_once', ['count' => $atOnce]);
        }

        if ($asking > 0) {
            $facts[] = trans_choice('integrations.proposal.count_asking', $asking);
        }

        return $facts;
    }

    /**
     * What a change gives the integration.
     *
     * @param  IntegrationProposal  $proposal
     * @param  IntegrationDefinitionData  $replaced
     * @return list<string>
     */
    private static function changeFactsOf(IntegrationProposal $proposal, IntegrationDefinitionData $replaced): array
    {
        $facts = $proposal->difference()->facts();

        if ($proposal->reading->destination !== $replaced->destination) {
            array_unshift($facts, __('integrations.proposal.new_address'));
        }

        if ($facts === []) {
            return [__('integrations.proposal.new_name')];
        }

        return $facts;
    }
}
