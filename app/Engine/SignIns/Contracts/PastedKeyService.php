<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Contracts;

use App\Engine\SignIns\Data\SignInFieldData;

/**
 * A service someone can also sign in to with a key they made there, in place of what its form asks first.
 */
interface PastedKeyService extends OutsideService
{
    /**
     * What is filled in with such a key.
     *
     * @return list<SignInFieldData>
     */
    public function pastedKeyFields(): array;
}
