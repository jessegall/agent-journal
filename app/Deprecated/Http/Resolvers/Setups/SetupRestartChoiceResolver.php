<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Setups;

use App\Deprecated\Http\Navigation\Declarations\NamedMenuRoute;
use App\Deprecated\Http\Navigation\Declarations\RecordMenuChoice;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Resolvers\Setups\SetupMenuSubject;

/**
 * Restart starts any run over from its first step.
 *
 * @extends AbstractResolver<RecordMenuChoice>
 */
#[Scoped]
final class SetupRestartChoiceResolver extends AbstractResolver
{
    public function __construct(private readonly SetupMenuSubject $subject) {}

    protected function resolveValue(): RecordMenuChoice
    {
        return new RecordMenuChoice(new NamedMenuRoute('setups.restart', $this->subject->revisionQuery()));
    }
}
