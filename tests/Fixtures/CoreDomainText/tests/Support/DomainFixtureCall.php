<?php

declare(strict_types=1);

// Core test support that arranges the ExternalDomain domain's records, which only the domain's own fixtures may do.
use Domain\External\Models\DomainRecord;

final class DomainFixtureCall
{
    public function createRecord(): DomainRecord
    {
        return DomainRecord::create();
    }
}
