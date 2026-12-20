<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of pieces of instructions, with the pieces the journal and its domains ship on the landing page beside it,
 * each leading to its text.
 */
#[TypeScript]
#[Route('/instructions', 'instructions.index')]
final class InstructionsIndexPage extends InstructionsPageLayout {}
