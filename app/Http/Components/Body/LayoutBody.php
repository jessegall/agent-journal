<?php

declare(strict_types=1);

namespace App\Http\Components\Body;

use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Component\Component;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A trusted rich body: HTML the journal's safe Markdown renderer made on the server, the one part shown as markup.
 */
#[TypeScript]
final class LayoutBody extends Component
{
    protected const string RENDERER = 'components/Body/LayoutBody';

    public function __construct(string $key, public readonly LayoutBodyData $body)
    {
        parent::__construct($key);
    }
}
