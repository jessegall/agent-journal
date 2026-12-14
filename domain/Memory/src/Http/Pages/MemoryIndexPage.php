<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of memories alone.
 */
#[TypeScript]
#[Route('/memories', 'memories.index')]
final class MemoryIndexPage extends MemoryPageLayout {}
