<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Http\Data\CreationFormData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Danger section at the end of the System page: the actions that cannot be undone, each of which needs a
 * confirmation, and the dialogs they open.
 */
#[TypeScript]
final class DangerSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<DangerActionData>  $actions
     * @param  list<CreationFormData>  $forms
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(DangerActionData::class)]
        public readonly array $actions,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
    ) {}
}
