<?php

declare(strict_types=1);

namespace App\Http\Controllers\Skills;

use App\Http\View\Skills\SkillsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Skills page, rendered from its page object, with the skill its address names read beside the list.
 */
final readonly class SkillsController
{
    public const string PAGE = 'accounts/Skills';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, SkillsPage::from());
    }
}
