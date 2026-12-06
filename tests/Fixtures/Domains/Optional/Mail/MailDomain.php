<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\Mail;

use App\Domains\Domain;
use App\Support\NamespaceExports;

final class MailDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain another one uses when it is there.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }
}
