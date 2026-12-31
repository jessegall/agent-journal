<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\Option;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * The address other machines on the home network open the journal at, as the host opened it.
 */
#[Scoped]
final readonly class NetworkAddress
{
    /**
     * The setting that opens the pages on the home network.
     */
    public const string SETTING = 'updates.network_address';

    /**
     * The address a journal gets unless another one on the network has it.
     */
    private const string FIRST = 'https://journal.local';

    /**
     * What the host reports in place of an address when it cannot open the ports of a web page.
     */
    private const string PORTS_IN_USE = 'ports';

    /**
     * What the host reports in place of an address when another journal on the machine opened its pages there.
     */
    private const string OTHER_JOURNAL = 'journal';

    /**
     * What the host reports in place of an address when its Docker cannot open the pages safely.
     */
    private const string UNSAFE_DOCKER = 'docker';

    public function __construct(
        private SharedFileReader $shared,
        #[Config('journal.updates.folder')]
        private string $folder,
        #[Config('app.url')]
        private string $journalAddress,
    ) {}

    /**
     * The switch with the address it opens; none for a journal that has an address of its own on the internet.
     *
     * @return list<SettingDeclaration>
     */
    public function declarations(): array
    {
        if (parse_url($this->journalAddress, PHP_URL_SCHEME) === 'https') {
            return [];
        }

        return [
            SettingDeclaration::switch(
                self::SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.network_address'),
                $this->description(),
                SettingGroup::System,
                isOnByDefault: true,
            ),
        ];
    }

    /**
     * The address the pages open at on the home network; none while they are closed.
     *
     * @return Option<string>
     */
    public function opened(): Option
    {
        return $this->reported()->filterNot(self::isInTheWay(...));
    }

    /**
     * The certificate the pages show there, for a machine to trust; none while they are closed.
     *
     * @return Option<string>
     */
    public function certificate(): Option
    {
        return $this->shared->textOf($this->reportPath('certificate.pem'))->map(trim(...));
    }

    /**
     * Where the pages open, or what is in the way.
     */
    private function description(): string
    {
        $address = $this->reported()->getOrElse(self::FIRST);

        return match ($address) {
            self::PORTS_IN_USE => __('core.engine.settings.declaration_registry.engine_settings.network_address_ports'),
            self::OTHER_JOURNAL => __('core.engine.settings.declaration_registry.engine_settings.network_address_journal'),
            self::UNSAFE_DOCKER => __('core.engine.settings.declaration_registry.engine_settings.network_address_docker'),
            default => __('core.engine.settings.declaration_registry.engine_settings.network_address_description', [
                'address' => $address,
            ]),
        };
    }

    /**
     * Whether the host reports what keeps the pages closed, and no address.
     */
    private static function isInTheWay(string $reported): bool
    {
        return in_array($reported, [self::PORTS_IN_USE, self::OTHER_JOURNAL, self::UNSAFE_DOCKER], true);
    }

    /**
     * Where the host reports that file about the pages on the home network.
     */
    private function reportPath(string $name): string
    {
        return "{$this->folder}/".UpdateFolder::REPORTS."/network/{$name}";
    }

    /**
     * What the host wrote last; none while the pages are closed.
     *
     * @return Option<string>
     */
    private function reported(): Option
    {
        return $this->shared->textOf($this->reportPath('address'))->map(trim(...));
    }
}
