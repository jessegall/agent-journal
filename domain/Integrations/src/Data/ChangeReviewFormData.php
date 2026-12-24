<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Enums\ActionChange;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The review of a change an agent proposes to an integration: what differs, what stays, and whether it still fits the
 * integration as it is now.
 */
#[TypeScript]
final class ChangeReviewFormData extends JournalData
{
    /**
     * @param  ReplacedTextData  $name
     * @param  ReplacedTextData  $address
     * @param  list<ChangedActionData>  $changes
     * @param  list<ChangedActionData>  $unchanged
     * @param  string  $unchangedLabel
     * @param  bool  $endsAllowAll  whether chats that allowed everything are asked again after it
     * @param  Option<ChangeNoticeData>  $notice
     * @param  bool  $canApprove
     * @param  string  $approveHref
     * @param  string  $refuseHref
     */
    public function __construct(
        public readonly ReplacedTextData $name,
        public readonly ReplacedTextData $address,
        #[DataCollectionOf(ChangedActionData::class)]
        public readonly array $changes,
        #[DataCollectionOf(ChangedActionData::class)]
        public readonly array $unchanged,
        public readonly string $unchangedLabel,
        public readonly bool $endsAllowAll,
        public readonly Option $notice,
        public readonly bool $canApprove,
        public readonly string $approveHref,
        public readonly string $refuseHref,
    ) {}

    /**
     * The review of the draft that was made of a proposed change.
     */
    public static function ofDraft(
        ServiceDraftData $draft,
        IntegrationProposal $proposal,
        IntegrationAccount $account,
    ): self {
        $difference = $proposal->difference();
        $unchanged = $difference->ofChange(ActionChange::Unchanged);
        $replaced = $proposal->replacedDefinition()->getOrElse($account->describedDefinition());

        return self::from([
            'name' => ReplacedTextData::between($account->displayName(), $proposal->name),
            'address' => ReplacedTextData::between($replaced->destination, $draft->destination()),
            'changes' => ChangedActionData::collect($difference->changes()),
            'unchanged' => ChangedActionData::collect($unchanged),
            'unchangedLabel' => ActionChange::Unchanged->countLabel(count($unchanged)),
            'endsAllowAll' => self::endsAllowAll($draft, $account),
            'notice' => ChangeNoticeData::findFor($proposal, $account),
            'canApprove' => $proposal->isWaiting() && $account->version === $draft->version,
            'approveHref' => route('integrations.services.approve-change', $draft->id),
            'refuseHref' => ReaderActionAddress::of(RefuseIntegrationProposalCommand::class, $proposal->id),
        ]);
    }

    /**
     * Whether a chat allows everything now, and an action that does more than read is new or changed.
     */
    private static function endsAllowAll(ServiceDraftData $draft, IntegrationAccount $account): bool
    {
        $next = $account->version + 1;
        $service = $draft->toService($draft->reading->name, ActionChoiceData::from(['isAll' => true]));

        return $account->allowed_chats !== []
            && $service->definition->replacing($account->describedDefinition(), $next)->changesWritesIn($next);
    }
}
