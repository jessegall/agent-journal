<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of scripts alone.
 */
#[TypeScript]
#[Route('/scripts', 'scripts.index')]
final class ScriptsIndexPage extends ScriptsPageLayout {}
