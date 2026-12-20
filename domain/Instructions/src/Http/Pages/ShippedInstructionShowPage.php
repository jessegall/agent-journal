<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\ShippedInstructionPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One instruction the journal or a domain ships, on its full page. It is only read.
 */
#[TypeScript]
#[Route('/instructions/built-in/{piece}', 'instructions.built-in')]
final class ShippedInstructionShowPage extends ShippedInstructionPageLayout {}
