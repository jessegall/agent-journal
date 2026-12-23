<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageComponentData;
use App\Http\Moments\RecordMomentData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Models\Automation;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run of an automation as the one line it has in the conversation.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class AutomationRunMomentData extends RecordMomentData
{
    /**
     * The component that draws the line.
     */
    private const string COMPONENT = 'components/conversation/AutomationRunLines';

    /**
     * @param  PageComponentData  $component
     * @param  string  $about
     * @param  string  $label
     * @param  string  $automationId
     * @param  ChatAutomationRunData  $run
     */
    public function __construct(
        PageComponentData $component,
        string $about,
        string $label,
        public readonly string $automationId,
        public readonly ChatAutomationRunData $run,
    ) {
        parent::__construct($component, $about, $label);
    }

    /**
     * The line of the run of the automation.
     */
    public static function of(AutomationContract $automation, ChatAutomationRunData $run): self
    {
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);
        $about = RecordReference::to(Automation::class, $automation->id)->toText();

        return new self($component, $about, $automation->title, $automation->id, $run);
    }
}
