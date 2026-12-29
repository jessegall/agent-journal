<?php

declare(strict_types=1);

namespace Extension\Library\Loans\Tests;

use Extension\Library\Loans\LoansDomain;

final class LoanTest
{
    public function test_the_domain_is_there(): LoansDomain
    {
        return new LoansDomain();
    }
}
