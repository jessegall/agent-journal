<?php

declare(strict_types=1);

namespace App\Http\Pages\Records\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Notifications\Data\ReadReceiptPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class ReadReceipt extends Component
{
    protected const string RENDERER = 'web/pages/web/ReadReceipt';

    public function __construct(string $key, public readonly ReadReceiptPartData $props)
    {
        parent::__construct($key);
    }
}
