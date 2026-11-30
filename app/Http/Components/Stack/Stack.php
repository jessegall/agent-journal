<?php

declare(strict_types=1);

namespace App\Http\Components\Stack;

use App\Http\Components\Component\Component;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class Stack extends Component
{
    protected const string RENDERER = 'components/Stack/Stack';

    /** @param list<Component> $children */
    public function __construct(
        string $key,
        #[DataCollectionOf(Component::class)]
        public readonly array $children,
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        return $this->children;
    }
}
