<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverScopes;

use App\Models\Support\JournalBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;

/**
 * A model with one scope that takes a value.
 */
final class Memo
{
    #[Scope]
    protected function titled(JournalBuilder $query, string $title): void {}
}
