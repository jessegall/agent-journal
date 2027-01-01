<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\SharedPage;

/**
 * A record that can be shared by a public link, whose class its domain registers and a policy guards.
 */
interface Shareable
{
    /**
     * The page a reader gets, made from this record alone; none while the record is not to be shared.
     *
     * @return Option<SharedPage>
     */
    public function sharedPage(): Option;

    /**
     * Whether the record is a draft that can be shared once it is published.
     */
    public function awaitsPublishing(): bool;
}
