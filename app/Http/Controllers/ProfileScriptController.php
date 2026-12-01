<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\View\Scripts\ProfileScriptPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The script page of one profile, rendered from its page object.
 */
final readonly class ProfileScriptController
{
    public const string PAGE = 'scripts/ProfileScript';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(string $profile): Response
    {
        return $this->inertia->render(self::PAGE, ProfileScriptPage::from(['profile' => $profile]));
    }
}
