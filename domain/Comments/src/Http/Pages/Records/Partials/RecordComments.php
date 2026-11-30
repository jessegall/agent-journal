<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages\Records\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Comments\Data\RecordCommentsPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RecordComments extends Component
{
    protected const string RENDERER = 'pages/comments/RecordComments';

    public function __construct(string $key, public readonly RecordCommentsPartData $props)
    {
        parent::__construct($key);
    }
}
