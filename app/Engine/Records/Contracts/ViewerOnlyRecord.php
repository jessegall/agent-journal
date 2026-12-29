<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Search\Contracts\PrivateRecord;

/**
 * A private record of which nothing reaches an actor who may not see it: no card, comment, label or count.
 *
 * @phpstan-require-extends RootModel
 */
interface ViewerOnlyRecord extends PrivateRecord
{
    /**
     * Refuses an actor who may not decide with whom the record is shared.
     */
    public function assertSharableBy(Actor $actor): void;

    /**
     * What a user has to know before sharing the record; none when there is nothing to say.
     *
     * @return Option<string>
     */
    public function shareNote(): Option;
}
