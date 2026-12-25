<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Settings\AppEnvironment;
use App\Engine\Settings\InstallationName;
use App\Http\AppContext\InstallationData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Http\Request;
use Override;

/**
 * The journal installation the page is served from: its name, version and host.
 *
 * @implements PageResolver<InstallationData>
 */
final readonly class InstallationDataResolver implements PageResolver
{
    private const string VERSION = '6';

    public function __construct(
        private Request $request,
        private InstallationName $installationName,
        private AppEnvironment $environment,
    ) {}

    /**
     * The installation's name, version and host.
     */
    #[Override]
    public function resolve(): InstallationData
    {
        $host = $this->request->getHost();
        $versionLabel = __('core.app_context.installation.version_label', ['version' => self::VERSION]);

        return InstallationData::from([
            'name' => $this->installationName->value(),
            'version' => self::VERSION,
            'versionLabel' => $versionLabel,
            'host' => $host,
            'isDevelopment' => $this->environment->isDevelopment(),
        ]);
    }
}
