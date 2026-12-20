<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Skills\Http\Layouts\SkillEditorPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill on its full page. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/skills/{skill}', 'skills.show')]
final class SkillShowPage extends SkillEditorPageLayout {}
