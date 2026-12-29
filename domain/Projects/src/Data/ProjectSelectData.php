<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting of a project with a few values to choose from, shown in place on its page.
 */
#[TypeScript]
final class ProjectSelectData extends JournalData
{
    /**
     * @param  string  $key  the field the chosen value is sent as
     * @param  string  $label
     * @param  string  $value
     * @param  list<ProjectSelectOptionData>  $options
     * @param  string  $save  the address the chosen value is posted to
     * @param  string  $linkLabel  a way to add one, after the values
     * @param  string  $linkHref
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $value,
        #[DataCollectionOf(ProjectSelectOptionData::class)]
        public readonly array $options,
        public readonly string $save,
        public readonly string $linkLabel,
        public readonly string $linkHref,
    ) {}
}
