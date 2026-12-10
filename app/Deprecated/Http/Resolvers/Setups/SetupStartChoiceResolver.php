<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Setups;

use App\Deprecated\Http\Navigation\Declarations\NamedMenuRoute;
use App\Deprecated\Http\Navigation\Declarations\RecordMenuChoice;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Resolvers\Setups\SetupMenuSubject;

/**
 * Start opens a run the owner set aside, at the step it held.
 *
 * @extends AbstractResolver<RecordMenuChoice|null>
 */
#[Scoped]
final class SetupStartChoiceResolver extends AbstractResolver
{
    public function __construct(private readonly SetupMenuSubject $subject) {}

    protected function resolveValue(): RecordMenuChoice|null
    {
        if ($this->subject->status !== SetupStatus::Dismissed) {
            return null;
        }

        return new RecordMenuChoice(new NamedMenuRoute('setups.open', $this->subject->revisionQuery()));
    }
}
