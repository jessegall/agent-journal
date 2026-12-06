<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Navigation\Declarations\NamedMenuRoute;
use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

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
