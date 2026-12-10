<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Contracts;

use App\Deprecated\Projects\Data\ProjectCloneReceiptData;
use Closure;
use SensitiveParameter;

/**
 * What the domains use of the project folders the journal manages itself: whether the agent daemon holds one yet, and
 * cloning a repository into it through the folder manager.
 *
 * @deprecated
 */
interface ProjectCheckoutStore
{
    /**
     * Whether the checkout is bound to a project.
     */
    public function isBound(string $exportId): bool;

    /**
     * Clones the repository the journal serves at the path into the managed folder of the export id, reading it with
     * the authorization header given, and names the origin; the receipt says the commit checked out or why it failed.
     *
     * @param  Closure(string): bool  $observe  reads the current progress and answers whether cloning should continue
     */
    public function cloneInto(
        string $exportId,
        string $operationId,
        string $journalPath,
        #[SensitiveParameter]
        string $authorization,
        string $originUrl,
        Closure $observe,
    ): ProjectCloneReceiptData;
}
