<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Models\AutomationDraft;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a draft in its chat: the integration that waits for its sign-in, or else whether to turn it on.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AutomationDraftCardData extends RecordCardData
{
    /**
     * The component that draws the buttons under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/DraftCardBody';

    /**
     * @param  string  $title
     * @param  Icon  $icon
     * @param  string  $badge  how far the draft is
     * @param  string  $href
     * @param  list<PageActionData>  $actions  the last one is what the viewer most likely wants
     * @param  list<AutomationApprovalData>  $approvals  what the viewer approves by turning it on
     * @param  Option<string>  $line  what holds it up
     */
    private function __construct(
        string $title,
        Icon $icon,
        string $badge,
        string $href,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
        #[DataCollectionOf(AutomationApprovalData::class)]
        public readonly array $approvals = [],
        public readonly Option $line = new None(),
    ) {
        $isWaiting = $actions !== [];
        $tone = $isWaiting ? StateTone::Waiting : StateTone::Quiet;
        $state = ReaderStateData::of($badge, $tone);
        $status = $isWaiting ? RecordCardStatus::Waiting : RecordCardStatus::Open;

        parent::__construct(__('automation.draft.label'), $title, $icon, $state, $status, $href, self::bodyOf($isWaiting));
    }

    /**
     * The card of the draft for someone who sees it.
     */
    public static function of(AutomationDraftData $draft): self
    {
        $href = self::hrefOf($draft->id);

        if (! $draft->canChange) {
            return new self($draft->name, Icon::Effort, $draft->leftLabel, $href);
        }

        foreach ($draft->integrations as $integration) {
            if (! $integration->state->permitsWork()) {
                return self::waiting(self::needOf($draft, $integration));
            }
        }

        if ($draft->left !== []) {
            return new self($draft->name, Icon::Effort, $draft->leftLabel, $href)
                ->withValue(RecordCardValueData::text($draft->leftLabel));
        }

        return self::waiting(new self(
            __('automation.draft.turn_on_question', ['name' => $draft->name]),
            Icon::Effort,
            $draft->leftLabel,
            $href,
            [$draft->run, $draft->turnOn->staying()],
            $draft->approvals,
        ));
    }

    /**
     * The card of the draft for someone who may not see what it is.
     */
    public static function hidden(AutomationDraft $draft): self
    {
        $badge = __('automation.status.draft');

        return new self(__('automation.restricted'), Icon::Effort, $badge, self::hrefOf($draft->id));
    }

    /**
     * The card with what the integration needs, such as its sign-in, or to do without it.
     */
    private static function needOf(AutomationDraftData $draft, AutomationIntegrationData $integration): self
    {
        $address = route(ReaderActionAddress::ROUTE, [
            'command' => class_basename(ChangeAutomationDraftCommand::class),
            'target' => $draft->id,
            'fields' => ['integrations' => [$integration->key => '']],
        ], absolute: false);

        $leaveOut = PageActionData::post(__('automation.draft.leave_out'), $address);

        $actions = $integration->action
            ->map(static fn (PageActionData $action): array => [$leaveOut, $action])
            ->getOrElse([$leaveOut]);

        return new self(
            $integration->name,
            $integration->icon,
            $integration->stateLabel,
            self::hrefOf($draft->id),
            $actions,
            line: new Some($integration->stateLabel),
        );
    }

    /**
     * The card as one that waits for the viewer.
     */
    private static function waiting(self $card): self
    {
        return $card->withValue(RecordCardValueData::waitsForViewer())->withIconStatus(IconStatus::Waiting);
    }

    /**
     * What stands under the title: the buttons of a draft that waits, nothing for another.
     */
    private static function bodyOf(bool $isWaiting): PageComponentData|Optional
    {
        if (! $isWaiting) {
            return Optional::create();
        }

        return PageComponentData::ofPage(self::class, self::BODY);
    }

    /**
     * The page of the draft.
     */
    private static function hrefOf(string $draftId): string
    {
        return route('automation_drafts.show', $draftId);
    }
}
