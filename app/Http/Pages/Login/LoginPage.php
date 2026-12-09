<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Attributes\DataResolver;
use App\Http\Data\LoginInput;
use App\Http\Pages\Login\Resolvers\LoginFormDataResolver;
use App\Http\Pages\PageObject;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in page: the form's starting values; the page lays them out itself.
 */
#[TypeScript]
final class LoginPage extends PageObject
{
    public const string COMPONENT = 'login/Index';

    public function __construct(
        #[DataResolver(LoginFormDataResolver::class)]
        public readonly ClosureLazy|LoginInput $form,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return 'Sign in';
    }
}
