<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use Domain\Rules\Http\Pages\Rules\RulesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Rules page, rendered from its page object.
 */
final readonly class RulesController
{
    public const string PAGE = 'rules/Index';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, RulesPage::from());
    }
}
