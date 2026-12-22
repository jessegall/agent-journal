<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Http\Data\CreationOptionData;

/**
 * Something another part of the journal lets a profile allow one by one, such as the actions of a service; its agents
 * have none of it until it is chosen. Each class carries its GrantKey.
 */
interface ProfileGrant
{
    /**
     * What is allowed, as the pages of a profile name it.
     */
    public function label(): string;

    /**
     * Everything that can be chosen now.
     *
     * @return list<CreationOptionData>
     */
    public function options(): array;
}
