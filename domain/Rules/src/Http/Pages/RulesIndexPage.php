<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Rules\Http\Layouts\RulesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of rules alone.
 */
#[TypeScript]
#[Route('/rules', 'rules.index')]
final class RulesIndexPage extends RulesPageLayout {}
