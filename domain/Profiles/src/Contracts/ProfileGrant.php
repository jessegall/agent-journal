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
     * What a page offers for the grant. Of many only the first by name, with those that are chosen already.
     *
     * @param  list<string>  $chosen
     * @return list<CreationOptionData>
     */
    public function options(array $chosen = []): array;

    /**
     * Those of the values that can be chosen now, also when the page does not show them.
     *
     * @param  list<string>  $values
     * @return list<string>
     */
    public function offeredAmong(array $values): array;
}
