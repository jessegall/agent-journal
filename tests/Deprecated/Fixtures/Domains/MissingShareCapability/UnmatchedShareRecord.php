<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\MissingShareCapability;

use App\Deprecated\Records\Contracts\Shareable;
use App\Deprecated\Records\Dtos\ShareRelationSet;
use App\Deprecated\Support\Data\RecordIdentity;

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
