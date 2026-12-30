<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Settings\AppEnvironment;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\CodeTheme;
use App\Engine\Settings\InstallationName;
use App\Http\AppContext\InstallationData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Http\Request;
use Override;

/**
 * The journal installation the page is served from: its name, version, host and the theme of its code.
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
        private Settings $settings,
    ) {}

    /**
     * The installation's name, version, host and the theme of its code.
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
            'codeTheme' => CodeTheme::chosen($this->settings),
        ]);
    }
}
