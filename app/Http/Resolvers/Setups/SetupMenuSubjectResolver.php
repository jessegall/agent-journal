<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Pages\Resolver;
use App\Setups\Models\SetupRun;

/**
 * Reads the owner's setup run a row's menu was asked for.
 *
 * @extends Resolver<SetupMenuSubject>
 */
final class SetupMenuSubjectResolver extends Resolver
{
    public function __construct(private readonly RecordMenuTargetData $target) {}

    public function resolve(): SetupMenuSubject
    {
        $run = SetupRun::findOfOwner($this->target->id);

        return new SetupMenuSubject($run->id, $run->status, $run->revision);
    }
}
