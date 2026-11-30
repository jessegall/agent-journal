<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Partials;

use App\Accounts\Data\AccountListData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class AddAccountPart extends Component
{
    protected const string RENDERER = 'profiles/pages/accounts/AddAccountPart';

    public function __construct(string $key, public readonly AccountListData $props)
    {
        parent::__construct($key);
    }
}
