<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\MissingShareCapability;

use App\Records\Contracts\Shareable;
use App\Records\Dtos\ShareRelationSet;
use App\Support\Data\RecordIdentity;

final class UnmatchedShareRecord implements Shareable
{
    public function __construct(private readonly string $id) {}

    public function shareIdentity(): RecordIdentity
    {
        return new RecordIdentity('missing-share-capability.record', $this->id);
    }

    public static function shareRelations(): ShareRelationSet
    {
        return ShareRelationSet::linked('records', 'share-nothing-advertises');
    }
}
