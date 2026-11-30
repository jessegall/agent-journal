<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Rules\Http\Pages\Rules\IndexFields as RulesPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<RulesPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Rules';

    protected const string FIELDS = RulesPageDataFields::class;
}
