<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Accounts\Data\AccountNoticesData;
use App\Web\Attributes\Deferred;
use App\Web\Attributes\Live;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
#[Deferred('section_web_bar_accounts_notices'), Live]
final class AccountNotices extends Component
{
    protected const string RENDERER = 'profiles/pages/accounts/AccountNotices';

    public function __construct(string $key, public readonly AccountNoticesData $props)
    {
        parent::__construct($key);
    }
}
