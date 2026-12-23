<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\InstructionEditorPageLayout;
use Domain\Instructions\Http\Requests\InstructionShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One instruction on its full page. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/instructions/{instruction}', 'instructions.show')]
#[PageRequest(InstructionShowRequest::class)]
final class InstructionShowPage extends InstructionEditorPageLayout {}
