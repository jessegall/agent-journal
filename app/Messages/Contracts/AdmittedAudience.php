<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

/**
 * The users the journal admits, read as an audience to notify that something changed; it grants nothing.
 *
 * @deprecated
 */
interface AdmittedAudience
{
    /**
     * @return list<string>
     */
    public function userIds(): array;
}
