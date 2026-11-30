<?php

declare(strict_types=1);

namespace App\Http\Components\Tabs;

use App\Http\Components\Component\Component;
use App\Http\Components\Tabs\LayoutTabData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Tabs extends Component
{
    protected const string RENDERER = 'components/Tabs/Tabs';

    /** @param list<LayoutTabData> $choices */
    public function __construct(
        string $key,
        #[DataCollectionOf(LayoutTabData::class)]
        public readonly array $choices,
        public readonly Component $shown,
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        yield $this->shown;
    }
}
