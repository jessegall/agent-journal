<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actions a record offers, in menu order; a domain's subclass builds them from its model in a from<Model>() method.
 */
#[TypeScript]
class RecordActionsData extends JournalData
{
    /**
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}

    /**
     * The actions in their order.
     *
     * @param  list<PageActionData>  $actions
     * @return static
     */
    public static function of(array $actions): static
    {
        return static::from(['actions' => $actions]);
    }
}
