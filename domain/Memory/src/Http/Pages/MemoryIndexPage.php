<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of memories alone.
 */
#[TypeScript]
final class MemoryIndexPage extends MemoryPageLayout {}
