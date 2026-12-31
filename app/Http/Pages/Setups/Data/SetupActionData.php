<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\SetupRegistry;
use App\Http\Data\DialogReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button of a setup step: its label and the address it goes to, or no address for one the page acts on itself.
 */
#[TypeScript]
final class SetupActionData extends JournalData
{
    public const string BACK_PARAMETER = 'back';

    /**
     * @param  string  $label
     * @param  Option<string>  $href
     * @param  Option<DialogReferenceData>  $dialog  the dialog it opens in place of an address
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $href,
        public readonly Option $dialog = new None(),
    ) {}

    /**
     * The button that goes back to the address, marked so that a step with a single way on lets the visitor stay.
     */
    public static function back(string $href): self
    {
        $separator = str_contains($href, '?') ? '&' : '?';
        $marked = $href.$separator.self::BACK_PARAMETER.'=1';

        return new self(__('core.frontend.words.back'), Option::fromValue($marked));
    }

    /**
     * Back to the dialog before this one.
     */
    public static function backTo(DialogReferenceData $dialog): self
    {
        return self::from([
            'label' => __('core.frontend.words.back'),
            'dialog' => $dialog,
        ]);
    }

    /**
     * The button that skips the setup.
     */
    public static function skip(Setup $setup): self
    {
        $href = route('setups.update', [
            'setup' => $setup->key,
            'change' => SetupRunChange::Skip,
        ]);

        return new self(self::skipLabel($setup), Option::fromValue($href));
    }

    /**
     * What the button that skips the setup says: the setup after the first account is left to look around.
     */
    private static function skipLabel(Setup $setup): string
    {
        if ($setup->key === SetupRegistry::WELCOME) {
            return __('core.pages.setups.action.skip.welcome_label');
        }

        return __('core.pages.setups.action.skip.label');
    }
}
