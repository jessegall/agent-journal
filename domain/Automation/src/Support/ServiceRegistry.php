<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\ServiceSource;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ServiceState;

/**
 * The integrations the automations of a record can use, as the domains that connect them say.
 */
final readonly class ServiceRegistry
{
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

        return $standings;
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
            $standing = $standings[$reference] ?? null;

            if ($standing === null) {
                $obstacles[$reference] = __('automation.service_obstacle.gone');
            } elseif (! $standing->state->permitsWork()) {
                $obstacles[$reference] = self::obstacleOf($standing);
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
        if ($standing->state->is(ServiceState::Elsewhere)) {
            return __('automation.service_obstacle.elsewhere', ['name' => $standing->name]);
        }

        return __('automation.service_obstacle.no_sign_in', ['name' => $standing->name]);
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
}
