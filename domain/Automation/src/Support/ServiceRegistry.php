<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\ServiceSource;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ServiceState;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * The integrations the automations of a record can use, as the domains that connect them say.
 */
#[Scoped]
final readonly class ServiceRegistry
{
    /**
     * What stands before the name of an integration that was not connected when the automation named it.
     */
    private const string NAMED = 'name:';

    public function __construct(private Journal $journal) {}

    /**
     * Every integration of the owner of the record.
     *
     * @param  RecordReference  $home
     * @return list<ServiceStanding>
     */
    public function offeredIn(RecordReference $home): array
    {
        $offered = [];

        foreach ($this->sources() as $source) {
            array_push($offered, ...$source->offeredIn($home));
        }

        return $offered;
    }

    /**
     * What an automation names each of the integrations by: the one the owner of the record has, or its name until it is
     * connected. None while no domain connects any.
     *
     * @param  list<string>  $names
     * @param  RecordReference  $home
     * @return list<string>
     */
    public function referencesFor(array $names, RecordReference $home): array
    {
        if ($names === [] || $this->sources() === []) {
            return [];
        }

        $offered = $this->offeredByName($home);

        return array_map(self::referenceOfName(?, $offered), $names);
    }

    /**
     * The same integrations, each named by its own reference once it is connected.
     */
    public function settledIn(ServiceUseBag $uses, RecordReference $home): ServiceUseBag
    {
        $standings = $this->namedStandingsOf($uses, $home);
        $settled = [];

        foreach ($uses->uses as $reference => $use) {
            $connected = Option::fromArraysValue($standings, $reference)
                ->flatMap(static fn (ServiceStanding $standing): Option => $standing->reference);

            $settled[$connected->getOrElse($reference)] = $use;
        }

        return new ServiceUseBag($settled);
    }

    /**
     * How each integration that can still be found stands, by the reference it was named with.
     *
     * @param  ServiceUseBag  $uses
     * @param  RecordReference  $home
     * @return array<string, ServiceStanding>
     */
    public function standingsOf(ServiceUseBag $uses, RecordReference $home): array
    {
        $references = $uses->references();
        $standings = [];

        if ($references === []) {
            return [];
        }

        foreach ($this->sources() as $source) {
            $standings += $source->standingsOf($references, $home);
        }

        return $standings + $this->namedStandingsOf($uses, $home);
    }

    /**
     * How each integration that was named by its name stands: the one the owner has by now, or one to connect.
     *
     * @param  ServiceUseBag  $uses
     * @param  RecordReference  $home
     * @return array<string, ServiceStanding>
     */
    private function namedStandingsOf(ServiceUseBag $uses, RecordReference $home): array
    {
        $named = array_filter($uses->references(), self::isNamed(...));
        $sources = $this->sources();

        if ($named === [] || $sources === []) {
            return [];
        }

        $offered = $this->offeredByName($home);
        $standings = [];

        foreach ($named as $reference) {
            $name = Str::after($reference, self::NAMED);

            $standings[$reference] = $offered[mb_strtolower($name)] ?? $sources[0]->missingNamed($name, $home);
        }

        return $standings;
    }

    /**
     * Whether the reference holds the name of an integration.
     */
    private static function isNamed(string $reference): bool
    {
        return str_starts_with($reference, self::NAMED);
    }

    /**
     * Every integration of the owner of the record by its name in small letters, the first of a name.
     *
     * @param  RecordReference  $home
     * @return array<string, ServiceStanding>
     */
    private function offeredByName(RecordReference $home): array
    {
        $byName = [];

        foreach ($this->offeredIn($home) as $standing) {
            $byName[mb_strtolower($standing->name)] ??= $standing;
        }

        return $byName;
    }

    /**
     * Why each integration that keeps a run from starting does so, by its reference; none when all of them can be used.
     *
     * @param  ServiceUseBag  $uses
     * @param  RecordReference  $home
     * @return array<string, string>
     */
    public function obstaclesOf(ServiceUseBag $uses, RecordReference $home): array
    {
        $standings = $this->standingsOf($uses, $home);
        $obstacles = [];

        foreach ($uses->references() as $reference) {
            $standing = Option::fromArraysValue($standings, $reference);

            if ($standing->isEmpty()) {
                $obstacles[$reference] = __('automation.service_obstacle.gone');

                continue;
            }

            $service = $standing->get();

            if (! $service->state->permitsWork()) {
                $obstacles[$reference] = self::obstacleOf($service);
            }
        }

        return $obstacles;
    }

    /**
     * Where a user connects another integration; empty while no domain connects any.
     */
    public function connectAddress(): string
    {
        foreach ($this->sources() as $source) {
            return $source->connectAddress();
        }

        return '';
    }

    /**
     * What is wrong with the integration, such as that it has no sign-in.
     */
    private static function obstacleOf(ServiceStanding $standing): string
    {
        $key = match ($standing->state) {
            ServiceState::Elsewhere => 'elsewhere',
            ServiceState::NotConnected => 'not_connected',
            default => 'no_sign_in',
        };

        return __("automation.service_obstacle.{$key}", ['name' => $standing->name]);
    }

    /**
     * The installed domains that connect services.
     *
     * @return list<ServiceSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ServiceSource::class)->make();
    }

    /**
     * The reference of the integration offered under the name, or the name itself until it is connected.
     *
     * @param  string  $name
     * @param  array<string, ServiceStanding>  $offered
     * @return string
     */
    private static function referenceOfName(string $name, array $offered): string
    {
        return Option::fromArraysValue($offered, mb_strtolower($name))
            ->flatMap(static fn (ServiceStanding $standing): Option => $standing->reference)
            ->getOrElse(self::NAMED.$name);
    }
}
