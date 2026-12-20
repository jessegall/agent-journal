<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts of the context menu every signed-in page has: its name, the name of a record's dots, and what it shows
 * while it reads, when it is empty and when it cannot open.
 */
#[TypeScript]
final class ShellMenuData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $moreActionsFor,
        public readonly string $openPage,
        public readonly string $loading,
        public readonly string $empty,
        public readonly string $unavailable,
        public readonly string $failed,
        public readonly string $back,
    ) {}

    /**
     * The menu's texts; the name of a record's dots holds :subject for the record's name.
     */
    public static function texts(): self
    {
        return new self(
            label: __('core.app_context.shell_menu.label'),
            moreActionsFor: __('core.app_context.shell_menu.more_actions_for'),
            openPage: __('core.app_context.shell_menu.open_page'),
            loading: __('core.app_context.shell_menu.loading'),
            empty: __('core.app_context.shell_menu.empty'),
            unavailable: __('core.app_context.shell_menu.unavailable'),
            failed: __('core.app_context.shell_menu.failed'),
            back: __('core.app_context.shell_menu.back'),
        );
    }
}
