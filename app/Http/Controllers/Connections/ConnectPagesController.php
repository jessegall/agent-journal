<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\View\Projects\ConnectPage;
use App\Http\View\Projects\DeviceApprovalPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Connections pages, rendered from their page objects: connected projects on its own page, and a terminal's
 * request the owner approves.
 */
final readonly class ConnectPagesController
{
    public const string CONNECT_PAGE = 'connections/Connect';

    public const string DEVICE_PAGE = 'connections/DeviceApproval';

    public function __construct(private ResponseFactory $inertia) {}

    public function connect(): Response
    {
        return $this->inertia->render(self::CONNECT_PAGE, ConnectPage::from());
    }

    public function device(string $code): Response
    {
        return $this->inertia->render(self::DEVICE_PAGE, DeviceApprovalPage::from(['userCode' => $code]));
    }
}
