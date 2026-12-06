<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\Twice;

use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\Optional\Mail\MailDomain;

final class TwiceDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Mail and optionally requires it too.';
    }

    public function requires(): array
    {
        return [MailDomain::class];
    }

    public function optionalRequires(): array
    {
        return [MailDomain::class];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
