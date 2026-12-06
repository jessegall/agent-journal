<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Navigation\Declarations\NamedMenuRoute;
use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Setups\Enums\SetupStatus;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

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
