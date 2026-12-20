<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a step goes on to: an address, such as a step of the setup, or a dialog. One that holds neither closes the dialog
 * the step stands in.
 */
#[TypeScript]
final class NextStepData extends JournalData
{
    /**
     * @param  Option<string>  $href
     * @param  Option<DialogReferenceData>  $dialog
     */
    public function __construct(
        public readonly Option $href,
        public readonly Option $dialog,
    ) {}

    /**
     * The step at the address.
     */
    public static function at(string $href): self
    {
        return self::from(['href' => $href]);
    }

    /**
     * The step the dialog shows.
     */
    public static function opening(DialogReferenceData $dialog): self
    {
        return self::from(['dialog' => $dialog]);
    }

    /**
     * The end of the steps.
     */
    public static function closing(): self
    {
        return self::from([]);
    }
}
