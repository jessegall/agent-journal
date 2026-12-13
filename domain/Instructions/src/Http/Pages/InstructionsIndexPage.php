<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of pieces of instructions alone.
 */
#[TypeScript]
final class InstructionsIndexPage extends InstructionsPageLayout {}
