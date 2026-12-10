<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Setups;

use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Resolvers\Setups\SetupMenuSubject;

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
        $run = SetupRunResolver::one($this->target->id)->resolve();

        return new SetupMenuSubject($run->id, $run->status, $run->revision);
    }
}
