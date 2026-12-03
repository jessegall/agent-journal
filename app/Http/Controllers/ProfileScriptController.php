<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\ProfileScript\ProfileScriptPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The script page of one profile, rendered from its page object.
 */
final readonly class ProfileScriptController
{
    public const string PAGE = 'scripts/Index';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        $page = ProfileScriptPage::from();

        return $this->inertia->render(self::PAGE, $page)->with('title', $page->title());
    }
}
