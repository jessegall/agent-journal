<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Sharing\PreviewFields as SharePreviewPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
