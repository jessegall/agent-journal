<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Attributes\ResolvedBy;
use App\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Http\Pages\Login\Resolvers\OpeningAddressResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The moment after signing in: the journal opens on the page the person first asked for, or the home page.
 */
#[TypeScript]
final class OpeningJournalPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'login/Opening';

    public function __construct(
        #[ResolvedBy(OpeningAddressResolver::class)]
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
