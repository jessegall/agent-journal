<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Skills\Http\Layouts\SkillEditorPageLayout;
use Domain\Skills\Http\Requests\SkillShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill on its full page. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/skills/{skill}', 'skills.show')]
#[PageRequest(SkillShowRequest::class)]
final class SkillShowPage extends SkillEditorPageLayout {}
