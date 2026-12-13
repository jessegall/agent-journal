<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Setups\Dtos\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button of a setup step: its label and the address it goes to, or no address for one the page acts on itself.
 */
#[TypeScript]
final class SetupActionData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string|null $href = null,
    ) {}

    /**
     * The button that goes back to the address.
     */
    public static function back(string $href): self
    {
        return new self(__('core.pages.setups.action.back.label'), $href);
    }

    /**
     * The button that skips the setup.
     */
    public static function skip(Setup $setup): self
    {
        $href = route('setups.update', ['setup' => $setup->key, 'change' => SetupRunChange::Skip]);

        return new self(__('core.pages.setups.action.skip.label'), $href);
    }
}
