<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Navigation\Contracts\DraftBuilders;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether an agent can draft a new document after asking a few questions.
 *
 * @extends Resolver<bool>
 */
#[Scoped]
final class DocumentCanDraftResolver extends Resolver
{
    public function __construct(private readonly DraftBuilders $builders) {}

    protected function resolveValue(): bool
    {
        return $this->builders->offersGuided('document');
    }
}
