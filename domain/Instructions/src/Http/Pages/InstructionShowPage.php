<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\InstructionEditorPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One instruction on its full page. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/instructions/{instruction}', 'instructions.show')]
final class InstructionShowPage extends InstructionEditorPageLayout {}
