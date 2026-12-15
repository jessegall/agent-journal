<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that waits while the chosen repository is cloned, in the setup and in the add project dialog: its texts.
 */
#[TypeScript]
final class CloneProgressData extends JournalData
{
    #[Computed]
    public string $continueLabel {
        get => __('integrations.pages.setups.github_connecting.continue_label');
    }

    #[Computed]
    public string $failedText {
        get => __('integrations.pages.setups.github_connecting.failed_text');
    }

    #[Computed]
    public string $tryAgainLabel {
        get => __('integrations.pages.setups.github_connecting.try_again_label');
    }

    /**
     * The step's title.
     */
    public static function title(): string
    {
        return __('integrations.pages.setups.github_connecting.title');
    }
}
