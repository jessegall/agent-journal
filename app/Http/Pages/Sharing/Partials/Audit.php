<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Sharing\Data\ShareAuditData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class Audit extends Component
{
    protected const string RENDERER = 'sharing/pages/sharing/AuditSection';

    public function __construct(string $key, public readonly ShareAuditData $props)
    {
        parent::__construct($key);
    }
}
