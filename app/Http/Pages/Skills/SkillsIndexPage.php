<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills page with no skill chosen: the list alone, its slot showing where to start.
 */
#[TypeScript]
final class SkillsIndexPage extends SkillsPage {}
