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
 * Continue shows the step an open run is at; a run that is not open has no step to continue.
 *
 * @extends AbstractResolver<RecordMenuChoice|null>
 */
#[Scoped]
final class SetupContinueChoiceResolver extends AbstractResolver
{
    public function __construct(private readonly SetupMenuSubject $subject) {}

    protected function resolveValue(): RecordMenuChoice|null
    {
        if ($this->subject->status !== SetupStatus::Open) {
            return null;
        }

        return new RecordMenuChoice(new NamedMenuRoute('setups.show'));
    }
}
