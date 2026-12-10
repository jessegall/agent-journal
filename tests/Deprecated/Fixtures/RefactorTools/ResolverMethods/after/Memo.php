<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverMethods;

use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\JournalBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;

/**
 * A model with one narrowing scope that takes a value.
 */
final class Memo extends Model
{
    #[Scope, ResolverNarrowing]
    protected function titled(JournalBuilder $query, string $title): void {}
}
