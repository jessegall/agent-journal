<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Records\RecordReference;
use Domain\Automation\Dto\ServiceStanding;

/**
 * A domain that connects outside services, and says which of them the automations of a record can use.
 */
interface ServiceSource
{
    /**
     * The integrations of the owner of the record, by the name of each.
     *
     * @param  RecordReference  $home
     * @return list<ServiceStanding>
     */
    public function offeredIn(RecordReference $home): array;

    /**
     * How each of these integrations stands for the record, by the reference it was named with. One that is gone, or
     * that belongs to somebody else than the owner of the record, is left out.
     *
     * @param  list<string>  $references
     * @param  RecordReference  $home
     * @return array<string, ServiceStanding>
     */
    public function standingsOf(array $references, RecordReference $home): array;

    /**
     * An integration the owner of the record has not connected yet, by its name, with where to do that.
     */
    public function missingNamed(string $name, RecordReference $home): ServiceStanding;

    /**
     * The address where a user connects another integration.
     */
    public function connectAddress(): string;
}
