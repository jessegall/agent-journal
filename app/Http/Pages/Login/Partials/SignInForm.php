<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Partials;

use App\Accounts\Data\LoginInput;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Http\Pages\Login\Resolvers\LoginInputResolver;
use App\Web\Attributes\Resolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class SignInForm extends Component
{
    protected const string RENDERER = 'pages/login/partials/SignInForm';

    public function __construct(
        string $key,
        #[Resolver(LoginInputResolver::class)]
        public readonly LoginInput $props,
    ) {
        parent::__construct($key);
    }
}
