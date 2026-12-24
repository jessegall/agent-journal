<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\FindingFilter;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the findings on a page are narrowed to, as its address says.
 */
#[TypeScript]
final class FindingFilterData extends JournalData
{
    /**
     * @param  list<string>  $rules
     * @param  Option<string>  $folder
     * @param  string  $name
     * @param  bool  $isNew
     */
    public function __construct(
        public readonly array $rules,
        public readonly Option $folder,
        public readonly string $name,
        public readonly bool $isNew,
    ) {}

    /**
     * The filter as a page reads it.
     */
    public static function fromFindingFilter(FindingFilter $filter): self
    {
        return self::from([
            'rules' => $filter->rules,
            'folder' => $filter->folder,
            'name' => $filter->name->getOrElse(''),
            'isNew' => $filter->isNew,
        ]);
    }
}
