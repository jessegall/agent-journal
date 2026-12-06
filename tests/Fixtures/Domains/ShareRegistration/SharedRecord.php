<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ShareRegistration;

use App\Records\Contracts\Shareable;
use App\Records\Dtos\ShareRelationSet;
use App\Support\Data\RecordIdentity;

final class SharedRecord implements Shareable
{
    public function __construct(private readonly string $id) {}

    public function shareIdentity(): RecordIdentity
    {
        return new RecordIdentity('share-registration.record', $this->id);
    }

    public static function shareRelations(): ShareRelationSet
    {
        return ShareRelationSet::owned('notes', 'share-note');
    }
}
