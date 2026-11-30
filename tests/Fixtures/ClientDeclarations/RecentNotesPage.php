<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RecentNotesPage extends RecipePage {}
