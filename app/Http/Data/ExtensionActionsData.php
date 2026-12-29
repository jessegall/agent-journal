<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an owner can do with one extension: the buttons, and the dialogs they open.
 */
#[TypeScript]
final class ExtensionActionsData extends JournalData
{
    /**
     * @param  list<PageActionData>  $buttons
     * @param  list<CreationFormData>  $forms
     */
    public function __construct(
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $buttons = [],
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms = [],
    ) {}
}
