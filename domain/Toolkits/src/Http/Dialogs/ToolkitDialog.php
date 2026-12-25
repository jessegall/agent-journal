<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Dialogs\DialogObject;
use App\Http\Requests\DialogRequest;
use Domain\Toolkits\Attributes\EditorMode;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Data\ToolReviewData;
use Domain\Toolkits\Enums\ToolkitEditorMode;
use Domain\Toolkits\Http\Support\ToolEditorReader;
use Domain\Toolkits\Http\Support\ToolkitEditorReader;
use Domain\Toolkits\Http\Support\ToolkitReviewReader;
use Domain\Toolkits\Http\Support\ToolReviewReader;
use Domain\Toolkits\Models\ToolkitEntry;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The editor of a toolkit in one mode.
 */
abstract class ToolkitDialog extends DialogObject
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(ToolkitEditorReader::class)]
    public ToolkitEditorReader $editors;

    #[Hidden, FromContainer(ToolkitReviewReader::class)]
    public ToolkitReviewReader $reviews;

    #[Hidden, FromContainer(ToolEditorReader::class)]
    public ToolEditorReader $tools;

    #[Hidden, FromContainer(ToolReviewReader::class)]
    public ToolReviewReader $toolReviews;

    /**
     * What saving the dialog makes.
     */
    #[Computed]
    public ToolkitEditorMode $mode {
        get => Reflector::of(static::class)->attribute(EditorMode::class)->mode;
    }

    /**
     * What the dialog starts with.
     */
    #[Computed]
    public ClosureLazy|ToolkitEditorData $editor {
        get => Lazy::closure(
            fn (): ToolkitEditorData => $this->editors->editorOf($this->mode, $this->toolkit()),
        );
    }

    /**
     * The toolkit as it is filled in now, read on every change of it.
     */
    #[Computed]
    public OptionalProp|ToolkitEditorReviewData $review {
        get => new OptionalProp(
            fn (): ToolkitEditorReviewData => $this->reviews->reviewOf($this->mode, $this->toolkit()),
        );
    }

    /**
     * What the form of a new tool in it starts with.
     */
    #[Computed]
    public ClosureLazy|ToolEditorData $tool {
        get => Lazy::closure($this->tools->editor(...));
    }

    /**
     * That new tool as it is filled in now, read on every change of it.
     */
    #[Computed]
    public OptionalProp|ToolReviewData $toolReview {
        get => new OptionalProp($this->toolReviews->review(...));
    }

    /**
     * The toolkit it copies or edits; none for a new one.
     *
     * @return Option<ToolkitEntry>
     */
    private function toolkit(): Option
    {
        return $this->request->findRecordId()->map(
            static fn (string $entryId): ToolkitEntry => ToolkitEntry::query()->available()->findOrFail($entryId),
        );
    }
}
