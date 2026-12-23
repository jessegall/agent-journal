<?php

declare(strict_types=1);

namespace App\Engine\Updates\Contracts;

use App\Engine\Options\Option;

/**
 * A domain that keeps GitHub accounts. An update takes the key from it for private code, also while the domain is off.
 */
interface GithubKeySource
{
    /**
     * The key of a GitHub account that an owner of the journal connected; none without one.
     *
     * @return Option<string>
     */
    public function githubKey(): Option;
}
