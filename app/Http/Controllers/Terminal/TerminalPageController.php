<?php

declare(strict_types=1);

namespace App\Http\Controllers\Terminal;

use App\Http\View\Terminals\TerminalPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * An agent's terminal page, rendered from its page object.
 */
final readonly class TerminalPageController
{
    public const string PAGE = 'web/Terminal';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(string $agent): Response
    {
        return $this->inertia->render(self::PAGE, TerminalPage::from(['agentId' => $agent]));
    }
}
