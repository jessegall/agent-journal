<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setup's row: its title, how far the viewer came, and its actions.
 */
#[TypeScript]
final class SetupListItemData extends ListPageItemData
{
    /**
     * @param  list<SetupRunActionData>  $actions
     */
    public function __construct(
        string $key,
        string $label,
        string $line,
        string $href,
        string|null $mark,
        string $markLabel,
        #[DataCollectionOf(SetupRunActionData::class)]
        public readonly array $actions,
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            href: $href,
            icon: Icon::Settings,
            mark: $mark,
            markLabel: $markLabel,
        );
    }
}
