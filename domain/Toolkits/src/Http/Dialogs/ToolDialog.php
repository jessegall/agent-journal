<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\DialogObject;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Data\ToolReviewData;
use Domain\Toolkits\Http\Support\ToolEditorReader;
use Domain\Toolkits\Http\Support\ToolReviewReader;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The form of a new tool on its own.
 */
#[TypeScript]
#[DialogComponent('components/dialog/ToolDialog')]
final class ToolDialog extends DialogObject
{
    #[Hidden, FromContainer(ToolEditorReader::class)]
    public ToolEditorReader $tools;

    #[Hidden, FromContainer(ToolReviewReader::class)]
    public ToolReviewReader $reviews;

    /**
     * What the form starts with.
     */
    #[Computed]
    public ClosureLazy|ToolEditorData $tool {
        get => Lazy::closure($this->tools->editor(...));
    }

    /**
     * The tool as it is filled in now, read on every change of it.
     */
    #[Computed]
    public OptionalProp|ToolReviewData $review {
        get => new OptionalProp($this->reviews->review(...));
    }
}
