<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class WaitingPlans extends Component
{
    protected const string RENDERER = 'pages/plans/partials/WaitingPlans';

    public function __construct(string $key, public readonly LayoutPartData $root)
    {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        yield $this->root;
    }
}
