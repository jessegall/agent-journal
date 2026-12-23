<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Domain\Memory\Http\Requests\MemoryIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of memories alone.
 */
#[TypeScript]
#[Route('/memories', 'memories.index')]
#[PageRequest(MemoryIndexRequest::class)]
final class MemoryIndexPage extends MemoryPageLayout {}
