<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Http\Pages\Skills\SkillShowPage;
use App\Http\Pages\Skills\SkillsIndexPage;

/**
 * The Skills page, rendered from its page object, with the skill its address names read beside the list.
 */
final readonly class SkillsController
{
    public function index(): SkillsIndexPage
    {
        return SkillsIndexPage::from();
    }

    public function skill(): SkillShowPage
    {
        return SkillShowPage::from();
    }
}
