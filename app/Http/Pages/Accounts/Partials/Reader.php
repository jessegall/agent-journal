<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Partials;

use App\Http\Components\Component\Component;
use App\Web\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[Optional]
final class Reader extends Component
{
    protected const string RENDERER = 'pages/accounts/partials/Reader';

    public function __construct(string $key, public readonly Component $body)
    {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        yield $this->body;
    }
}
