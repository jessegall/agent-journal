<?php

declare(strict_types=1);

namespace App\Engine\Docker\Concerns;

use App\Engine\Docker\Dto\EnvironmentVariableBag;

/**
 * Gives a start with an environment a copy with more variables in it.
 */
trait MergesEnvironment
{
    /**
     * The same start with every variable of the environment as well, which wins over one of the same name.
     */
    public function withEnvironment(EnvironmentVariableBag $environment): static
    {
        $merged = $this->environment->merge($environment);

        return clone ($this, ['environment' => $merged]);
    }
}
