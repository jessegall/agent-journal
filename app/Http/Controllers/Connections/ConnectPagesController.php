<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\View\Projects\DeviceApprovalPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The page of a terminal's request the owner approves, rendered from its page object.
 */
final readonly class ConnectPagesController
{
    public const string DEVICE_PAGE = 'connections/DeviceApproval';

    public function __construct(private ResponseFactory $inertia) {}

    public function device(string $code): Response
    {
        return $this->inertia->render(self::DEVICE_PAGE, DeviceApprovalPage::from(['userCode' => $code]));
    }
}
