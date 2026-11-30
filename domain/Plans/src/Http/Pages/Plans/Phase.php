<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Components\Page\RecipePage;
use Domain\Plans\Http\Pages\Plans\PhaseFields as PhasePageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Phase extends RecipePage
{
    /**
     * @use Buildable<PhasePageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Phase';

    protected const string FIELDS = PhasePageDataFields::class;
}
