<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\SignedInAccountResolver;

/**
 * The QR code an authenticator app scans to add the signed-in account, as an SVG.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class QrCodeDataResolver extends PageDataResolver
{
    public function __construct(private readonly SignedInAccountResolver $account) {}

    protected function resolveValue(): string
    {
        return $this->account->resolve()->twoFactorQrCodeSvg();
    }
}
