<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Partials;

use App\Http\Components\Component\Component;
use App\Processes\Data\ClassificationRuleRowData;
use App\Web\Attributes\Deferred;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[Deferred('review_rules')]
final class Rules extends Component
{
    protected const string RENDERER = 'pages/requests/partials/Rules';

    /** @param list<ClassificationRuleRowData> $rows */
    public function __construct(
        string $key,
        #[DataCollectionOf(ClassificationRuleRowData::class)]
        public readonly array $rows,
    ) {
        parent::__construct($key);
    }
}
