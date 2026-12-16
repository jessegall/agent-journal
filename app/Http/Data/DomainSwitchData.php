<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The switch of a domain on the settings page, named after the domain: whether it is on or always on, the line on what
 * goes off or comes on with it, the question before it is switched off, and where the switch posts with the notice it
 * shows after.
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

    public function __construct(
        public readonly string $label,
        public readonly bool $isCore,
        public readonly bool $isOn,
        public readonly string $line,
        public readonly string $confirmTitle,
        public readonly string $confirmLabel,
        public readonly string $cancelLabel,
        public readonly string $notice,
        public readonly string $href,
    ) {}
}
