<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use Domain\Projects\Dto\RepositoryHost;

/**
 * Names the service a repository stands at.
 */
interface RepositoryHostSource
{
    /**
     * The repository of the remote at its service; none for a remote at another one.
     *
     * @param  string  $remote  its address, however it is written
     * @return Option<RepositoryHost>
     */
    public function hostOf(string $remote): Option;
}
