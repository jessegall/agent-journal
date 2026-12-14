<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Skills\Http\Layouts\SkillsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of skills alone.
 */
#[TypeScript]
#[Route('/skills', 'skills.index')]
final class SkillsIndexPage extends SkillsPageLayout {}
