<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use Domain\Integrations\Enums\ChatAccountAccess;

/**
 * A service a user connected, as other domains get it.
 */
interface ServiceContract extends ApiRecord
{
    /**
     * The user who connected it.
     */
    public string $ownerActorId { get; }

    /**
     * What its user calls it.
     */
    public string $name { get; }

    /**
     * Whether nothing can be changed through it.
     */
    public bool $isReadOnly { get; }

    /**
     * What a list of an agent can set for it, the least first.
     *
     * @var list<ChatAccountAccess>
     */
    public array $accesses { get; }
}
