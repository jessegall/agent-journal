<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Support\MarkdownText;
use Domain\Documents\Contracts\Reports\ReportSource;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The text of the report the page names, as safe HTML.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class ReportBodyDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly ReportSource $reports,
    ) {}

    protected function resolveValue(): string
    {
        $report = $this->reports->show($this->request->targetNumber());

        return MarkdownText::body($report->body)->toSafeHtml();
    }
}
