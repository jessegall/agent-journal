<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The leading actions of a record, which its header draws as buttons, with the forms they open. The other actions stand
 * in its menu, which is read once it opens.
 */
#[TypeScript]
final class ReaderActionsData extends JournalData
{
    /**
     * @param  list<PageActionData>  $actions
     * @param  list<CreationFormData>  $forms
     */
    public function __construct(
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
    ) {}
}
