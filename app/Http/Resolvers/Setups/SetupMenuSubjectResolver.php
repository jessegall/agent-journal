<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Resolvers\Setups\SetupRunResolver;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the owner's setup run a row's menu was asked for.
 *
 * @extends AbstractResolver<SetupMenuSubject>
 */
#[Scoped]
final class SetupMenuSubjectResolver extends AbstractResolver
{
    public function __construct(private readonly RecordMenuTargetData $target) {}

    protected function resolveValue(): SetupMenuSubject
    {
        $run = SetupRunResolver::ownedWithId($this->target->id)->resolve();

        return new SetupMenuSubject($run->id, $run->status, $run->revision);
    }
}
