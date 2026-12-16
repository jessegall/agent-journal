<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Http\AppContext\InstallationData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;
use Override;

/**
 * The journal installation the page is served from: its name, version and host.
 *
 * @implements PageResolver<InstallationData>
 */
final readonly class InstallationDataResolver implements PageResolver
{
    /**
     * The version.
     */
    private const string VERSION = '6';

    /**
     * The environment the journal runs in while it is developed.
     */
    private const string DEVELOPMENT = 'local';

    public function __construct(
        private Request $request,
        #[Config('app.name')]
        private string $installationName,
        #[Config('app.env')]
        private string $environment,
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
            'name' => $this->installationName,
            'version' => self::VERSION,
            'versionLabel' => $versionLabel,
            'host' => $host,
            'isHosted' => false,
            'isDevelopment' => $this->environment === self::DEVELOPMENT,
        ]);
    }
}
