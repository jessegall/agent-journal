<?php

declare(strict_types=1);

namespace Extension\Archive\Loans\Tests;

use Extension\Archive\Loans\LoansDomain;

final class LoanTest
{
    public function test_the_domain_is_there(): LoansDomain
    {
        return new LoansDomain();
    }
}
