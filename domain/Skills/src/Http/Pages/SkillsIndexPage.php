<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use Domain\Skills\Http\Layouts\SkillsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of skills alone.
 */
#[TypeScript]
final class SkillsIndexPage extends SkillsPageLayout {}
