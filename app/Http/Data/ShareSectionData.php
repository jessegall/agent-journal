<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A second way to share in the share dialog: its choice beside agents and projects, and the component that draws it.
 */
#[TypeScript]
final class ShareSectionData extends JournalData
{
    /**
     * @param  PageComponentData  $component
     * @param  JournalData  $content
     * @param  string  $label  the name of the choice
     * @param  string  $line  what the choice gives
     * @param  Icon  $icon
     * @param  Option<string>  $activeUntil  when what it shares now ends; none while nothing is shared
     * @param  bool  $isUnderWay  whether the dialog opens on it, as something of it is being made
     */
    public function __construct(
        public readonly PageComponentData $component,
        public readonly JournalData $content,
        public readonly string $label,
        public readonly string $line,
        public readonly Icon $icon,
        public readonly Option $activeUntil = new None(),
        public readonly bool $isUnderWay = false,
    ) {}
}
