<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button of a setup step: its label and the address it goes to, or no address for one the page acts on itself.
 */
#[TypeScript]
final class SetupActionData extends JournalData
{
    /**
     * The back parameter.
     */
    public const string BACK_PARAMETER = 'back';

    public function __construct(
        public readonly string $label,
        public readonly string|null $href = null,
    ) {}

    /**
     * The button that goes back to the address, marked so that a step with a single way on lets the visitor stay.
     */
    public static function back(string $href): self
    {
        $separator = str_contains($href, '?') ? '&' : '?';
        $marked = $href.$separator.self::BACK_PARAMETER.'=1';

        return new self(__('core.pages.setups.action.back.label'), $marked);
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
