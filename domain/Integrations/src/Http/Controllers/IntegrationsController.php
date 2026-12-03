<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Http\Contracts\LivePageProps;
use Domain\Integrations\Http\Pages\Integrations\IntegrationsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Integrations page, rendered from its page object.
 */
final readonly class IntegrationsController
{
    public const string PAGE = 'integrations/Index';

    /**
     * The props read again when a connected account changes, so a handover finished on a computer shows at once.
     */
    private const array LIVE = ['layout', 'github'];

    public function __construct(private ResponseFactory $inertia, private LivePageProps $live) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, $this->live->page(IntegrationsPage::from(), self::LIVE));
    }
}
