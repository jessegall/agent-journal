<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Grants\Contracts;

use App\Deprecated\Access\Grants\Dtos\Approval;
use PhpOption\Option;

/**
 * A user's approval kept as a record: who approved what and when, whether it still holds, and its end. A grant is only
 * the approval: revoking it never deletes a credential, and deleting a credential never revokes it.
 *
 * @deprecated
 */
interface Grant
{
    /**
     * Who approved what and when; none while nobody has approved it yet.
     *
     * @return Option<Approval>
     */
    public function approval(): Option;

    /**
     * Whether the approval still holds now.
     */
    public function isInForce(): bool;

    /**
     * Ends the grant once and raises its fact; false, with nothing changed, when it had already ended.
     */
    public function revoke(): bool;
}
