<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Support\MarkdownText;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Http\Requests\TaskRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A task's brief as safe HTML: its Markdown drawn, nothing in it run. The only read of the page that draws it.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class TaskBriefDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskVisibility $visibility,
    ) {}

    protected function resolveValue(): string
    {
        return MarkdownText::safeHtmlOf($this->visibility->visibleTask($this->request->targetId())->brief);
    }
}
