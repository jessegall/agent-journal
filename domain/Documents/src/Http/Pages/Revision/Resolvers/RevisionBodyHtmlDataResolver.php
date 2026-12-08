<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revision\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Support\MarkdownText;
use Illuminate\Container\Attributes\Scoped;

/**
 * The text of the revision the revision page names, as safe HTML.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class RevisionBodyHtmlDataResolver extends PageDataResolver
{
    public function __construct(private readonly RevisionDataResolver $revision) {}

    protected function resolveValue(): string
    {
        return MarkdownText::body($this->revision->resolve()->body)->toSafeHtml();
    }
}
