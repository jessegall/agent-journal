<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\Mail;

use App\Domains\Domain;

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
}
