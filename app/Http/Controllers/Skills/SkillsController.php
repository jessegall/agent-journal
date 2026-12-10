<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Skills\SkillShowPage;
use App\Http\Pages\Skills\SkillsIndexPage;
use Inertia\Response;

/**
 * The Skills page, rendered from its page object, with the skill its address names read beside the list.
 *
 * @deprecated
 */
final readonly class SkillsController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(SkillsIndexPage::class);
    }

    public function skill(): Response
    {
        return $this->renderPage(SkillShowPage::class);
    }
}
