<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Requests\DomainRequest;
use App\Http\Support\DomainSettingsAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * An address under the settings that only names a domain, such as the page a domain adds there while that domain is off.
 */
final readonly class OpenDomainSettingsController
{
    public function __construct(private Redirector $redirect) {}

    /**
     * Leads to the settings of the domain, where it is switched on.
     */
    public function __invoke(DomainRequest $request): RedirectResponse
    {
        return $this->redirect->to(DomainSettingsAddress::of($request->domain()));
    }
}
