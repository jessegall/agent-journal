<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Http\Pages\Skills\SkillsPage;

/**
 * The Skills page, rendered from its page object, with the skill its address names read beside the list.
 */
final readonly class SkillsController
{
    public const string PAGE = SkillsPage::COMPONENT;

    public function __invoke(): SkillsPage
    {
        return SkillsPage::from();
    }
}
