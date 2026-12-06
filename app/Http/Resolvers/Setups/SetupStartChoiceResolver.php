<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Navigation\Declarations\NamedMenuRoute;
use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Setups\Enums\SetupStatus;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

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
