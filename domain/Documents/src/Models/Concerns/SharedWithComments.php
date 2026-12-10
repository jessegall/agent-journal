<?php

declare(strict_types=1);

namespace Domain\Documents\Models\Concerns;

use App\Records\Contracts\Shareable;
use App\Records\Dtos\ShareRelationSet;
use App\Support\Data\RecordIdentity;

/**
 * For a Documents record that can be shared with its comments, which its provider reads live as owned children.
 *
 * @phpstan-require-implements Shareable
 *
 * @deprecated
 */
trait SharedWithComments
{
    public const string SHARED_COMMENTS = 'comments';

    public function shareIdentity(): RecordIdentity
    {
        return new RecordIdentity(self::linkType(), $this->id);
    }

    public static function shareRelations(): ShareRelationSet
    {
        return ShareRelationSet::owned(self::SHARED_COMMENTS, 'share-comment');
    }
}
