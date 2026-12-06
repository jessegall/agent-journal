<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revision\Resolvers;

use App\Http\Pages\Resolver;
use App\Support\MarkdownText;
use Illuminate\Container\Attributes\Scoped;

/**
 * The text of the revision the revision page names, as safe HTML.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class RevisionBodyHtmlResolver extends Resolver
{
    public function __construct(private readonly RevisionResolver $revision) {}

    protected function resolveValue(): string
    {
        return MarkdownText::body($this->revision->resolve()->body)->toSafeHtml();
    }
}
