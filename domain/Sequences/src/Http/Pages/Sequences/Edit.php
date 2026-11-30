<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Sequences\Http\Pages\Sequences\EditFields as SequenceEditorPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Edit extends RecipePage
{
    /** @use Buildable<SequenceEditorPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Edit steps';

    protected const string FIELDS = SequenceEditorPageDataFields::class;
}
