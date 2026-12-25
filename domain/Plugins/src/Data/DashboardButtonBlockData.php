<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Domain\Plugins\Enums\DashboardButtonStatus;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button that runs a tool of the plugin, with how that goes or went.
 */
#[TypeScript]
final class DashboardButtonBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Button->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Button;
    }

    /**
     * @param  string  $label
     * @param  string  $key  what tells it from the other buttons
     * @param  DashboardButtonStatus  $status
     * @param  string  $busyWord
     * @param  string  $pressHref
     * @param  Option<string>  $since  when its tool started, while it runs
     * @param  Option<string>  $stopHref  while its tool runs
     * @param  Option<string>  $endedAt
     * @param  Option<string>  $text  what the tool printed, or why it failed
     */
    public function __construct(
        public readonly string $label,
        public readonly string $key,
        public readonly DashboardButtonStatus $status,
        public readonly string $busyWord,
        public readonly string $pressHref,
        public readonly Option $since,
        public readonly Option $stopHref,
        public readonly Option $endedAt,
        public readonly Option $text,
    ) {}
}
