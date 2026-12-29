<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The switch of a domain on the settings page, named after the domain: whether it is on or always on, the line on what
 * goes off or comes on with it, the confirmation before it is switched off with what stops for good, and the action that
 * turns it the other way, with the notice it shows after.
 */
#[TypeScript]
final class DomainSwitchData extends JournalData
{
    /**
     * What a domain the journal cannot run without shows in place of its switch.
     */
    #[Computed]
    public string $alwaysOnLabel {
        get => __('core.pages.settings.domain_switch.always_on_label');
    }

    /**
     * @param  string  $label
     * @param  bool  $isCore
     * @param  bool  $isOn
     * @param  string  $line
     * @param  list<string>  $stoppingLines  what stops for good when it is switched off; none while it is off
     * @param  string  $confirmTitle
     * @param  string  $confirmLabel
     * @param  string  $cancelLabel
     * @param  PageActionData  $action
     */
    public function __construct(
        public readonly string $label,
        public readonly bool $isCore,
        public readonly bool $isOn,
        public readonly string $line,
        public readonly array $stoppingLines,
        public readonly string $confirmTitle,
        public readonly string $confirmLabel,
        public readonly string $cancelLabel,
        public readonly PageActionData $action,
    ) {}
}
