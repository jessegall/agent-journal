<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Sharing\PreviewFields as SharePreviewPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Preview extends RecipePage
{
    /**
     * @use Buildable<SharePreviewPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Share';

    protected const string FIELDS = SharePreviewPageDataFields::class;
}
