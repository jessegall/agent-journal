<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ShelfBuiltPage extends RecipePage {}
