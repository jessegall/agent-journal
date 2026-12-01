<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\View\Profiles\ProfilesPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Profiles page, on its own address and with a profile read beside the list, rendered from its page object.
 */
final readonly class ProfilesController
{
    public const string PAGE = 'accounts/Profiles';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, ProfilesPage::from());
    }
}
