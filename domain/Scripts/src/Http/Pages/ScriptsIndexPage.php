<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Http\Requests\ScriptIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of scripts alone.
 */
#[TypeScript]
#[Route('/scripts', 'scripts.index')]
#[PageRequest(ScriptIndexRequest::class)]
final class ScriptsIndexPage extends ScriptsPageLayout {}
