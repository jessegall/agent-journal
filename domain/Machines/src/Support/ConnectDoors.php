<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Domain\Machines\Dto\MachineSite;
use Domain\Machines\Exceptions\MachineRefused;
use Illuminate\Container\Attributes\Config;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * The two doors a machine that runs processes may come through: the https address of the journal and the port of its
 * own network. No other address leads there.
 */
final readonly class ConnectDoors
{
    public const string INTERNET = 'machines.internet';

    private const string ON = 'on';

    private const string OFF = 'off';

    public function __construct(
        private Settings $settings,
        private MachineNetwork $network,
        private MachineAddress $address,
        #[Config('app.url')]
        private string $url,
    ) {}

    /**
     * The setting for the https address, which starts on.
     */
    public static function declaration(): SettingDeclaration
    {
        return new SettingDeclaration(
            self::INTERNET,
            __('machines.internet'),
            __('machines.internet_description'),
            SettingGroup::Domain,
            SettingType::Choice,
            self::ON,
            choices: self::choices(...),
            isForUsers: true,
        );
    }

    /**
     * Whether the journal has an https address, so the Internet door can exist.
     */
    public function hasSecureAddress(): bool
    {
        return str_starts_with($this->url, 'https://');
    }

    /**
     * The name a request has to give at the https address, with its port; none while that door is closed.
     *
     * @return Option<string>
     */
    public function front(): Option
    {
        $parts = parse_url($this->url) ?: [];
        $port = Option::fromValue($parts['port'] ?? null);

        return Option::fromValue($parts['host'] ?? null)
            ->filter(fn (): bool => $this->isOpenTo($parts))
            ->map(self::withPort(?, $port));
    }

    /**
     * Whether the port of the own network is open.
     */
    public function isNetworkOpen(): bool
    {
        return $this->network->isOn();
    }

    /**
     * The address a new line leads to: the https one while its door is open, else that of the own network.
     *
     * @return MachineSite
     *
     * @throws MachineRefused when no door is open, or the network has no address yet
     */
    public function lineSite(): MachineSite
    {
        if ($this->front()->isDefined()) {
            return new MachineSite(rtrim($this->url, '/'));
        }

        if (! $this->isNetworkOpen()) {
            throw MachineRefused::noDoor();
        }

        try {
            return $this->address->networkSite();
        } catch (ServiceUnavailableHttpException $starting) {
            throw MachineRefused::noAddress($starting);
        }
    }

    /**
     * On or off.
     *
     * @return list<SettingChoiceData>
     */
    private static function choices(): array
    {
        $on = __('machines.internet_on');
        $off = __('machines.internet_off');

        return [SettingChoiceData::of(self::ON, $on), SettingChoiceData::of(self::OFF, $off)];
    }

    /**
     * Whether the address is an https one and the Internet door is switched on.
     *
     * @param  array<string, int|string>  $parts  of the address
     * @return bool
     */
    private function isOpenTo(array $parts): bool
    {
        return data_get($parts, 'scheme') === 'https' && $this->settings->textOf(self::INTERNET) === self::ON;
    }

    /**
     * The host with its port, when it has one.
     *
     * @param  string  $host
     * @param  Option<int>  $port
     * @return string
     */
    private static function withPort(string $host, Option $port = new None()): string
    {
        return $port->map(static fn (int $at): string => "{$host}:{$at}")->getOrElse($host);
    }
}
