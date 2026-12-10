<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Login;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Login\Resolvers\AddressDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The moment after signing in: the journal opens on the page the user first asked for, or the home page.
 *
 * @deprecated
 */
#[TypeScript]
final class OpeningJournalPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'login/Opening';

    public function __construct(
        #[DataResolver(AddressDataResolver::class)]
        public readonly ClosureLazy|string $address,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function setupTitle(): string
    {
        return 'Your journal';
    }

    protected function title(): string
    {
        return 'Opening your journal';
    }

    protected function line(): string
    {
        return '';
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
