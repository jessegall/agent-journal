<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Http\Cards\AutomationsCard;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordMomentData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run of an automation as the one line it has in the conversation.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AutomationRunMomentData extends RecordMomentData
{
    /**
     * The component that draws the line.
     */
    private const string COMPONENT = 'components/chat/AutomationRunLines';

    /**
     * @param  PageComponentData  $component
     * @param  string  $about
     * @param  string  $label
     * @param  string  $automationId
     * @param  ChatAutomationRunData  $run
     * @param  string  $panelHref  the chat with its automations beside it
     */
    public function __construct(
        PageComponentData $component,
        string $about,
        string $label,
        #[Ulid]
        public readonly string $automationId,
        public readonly ChatAutomationRunData $run,
        public readonly string $panelHref,
    ) {
        parent::__construct($component, $about, $label);
    }

    /**
     * The line of the run in the chat its automation stands in, with the words of its action once that is done.
     */
    public static function of(AutomationRun $run, string $doneLabel): self
    {
        $automation = $run->automation;
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);
        $about = RecordReference::of($automation)->toText();
        $shownRun = ChatAutomationRunData::ofRun($run->asResource(), $doneLabel);
        $panelHref = AutomationsCard::hrefIn($automation->homeReference()->id);

        return new self($component, $about, $automation->title, $automation->id, $shownRun, $panelHref);
    }
}
