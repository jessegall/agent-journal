<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Navigation\Declarations\NamedMenuRoute;
use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Pages\Resolver;

/**
 * Restart starts any run over from its first step.
 *
 * @extends Resolver<RecordMenuChoice>
 */
final class SetupRestartChoiceResolver extends Resolver
{
    public function __construct(private readonly SetupMenuSubject $subject) {}

    public function resolve(): RecordMenuChoice
    {
        return new RecordMenuChoice(new NamedMenuRoute('setups.restart', $this->subject->revisionQuery()));
    }
}
