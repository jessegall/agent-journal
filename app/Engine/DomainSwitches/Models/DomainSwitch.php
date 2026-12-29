<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Models;

use App\Engine\Domains\RootModel;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\CreateDomainSwitchData;
use App\Engine\DomainSwitches\Dto\SwitchedDomain;
use App\Engine\DomainSwitches\Events\DomainSwitchUpdated;
use App\Engine\DomainSwitches\Exceptions\DomainSwitchRefused;
use App\Engine\DomainSwitches\Resources\DomainSwitchResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Whether one domain of the journal is switched on or off, by its class; a domain without a switch is on.
 *
 * @property string $id
 * @property string $domain
 * @property bool $is_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forDomain(string $domain)
 * @method static \App\Engine\Domains\ModelQuery<static> forDomains(list<string> $domains)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> switchedOff()
 *
 * @mixin \Eloquent
 */
#[Table('domain_switches')]
final class DomainSwitch extends RootModel
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_on' => true];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['is_on' => 'boolean'];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the switch of a domain, on until it is switched.
     */
    public static function create(CreateDomainSwitchData $data): self
    {
        $switch = new self();

        $switch->fillFromData($data);

        $switch->save();

        return $switch;
    }

    // ----------[ Mutations ]----------

    /**
     * Switches the domain on or off; switching it on also switches on every domain it requires. A domain the journal
     * cannot run without is never switched off.
     */
    public function updateWith(SwitchedDomain $domain, UpdateDomainSwitchData $data): void
    {
        self::assertSwitchable($domain, $data);

        $this->fillFromData($data);

        $this->save();

        /**
         * @var class-string $class
         */
        $class = $this->domain;

        $this->raise(new DomainSwitchUpdated($this->id, $this->is_on, $class));

        if ($this->is_on) {
            self::query()->forDomains($domain->required)->switchedOff()->update(['is_on' => true]);
        }
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DomainSwitchResource
    {
        return DomainSwitchResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses switching off a domain the journal cannot run without, or one that, with the domains that go off with it,
     * still runs work.
     */
    private static function assertSwitchable(SwitchedDomain $domain, UpdateDomainSwitchData $data): void
    {
        $isCoreSwitchedOff = $domain->isCore && ! $data->isOn;
        $isBusySwitchedOff = $domain->runningWork !== [] && ! $data->isOn;

        throw_if($isCoreSwitchedOff, DomainSwitchRefused::coreDomain($domain->label));
        throw_if($isBusySwitchedOff, DomainSwitchRefused::busy($domain->label, $domain->runningWork));
    }

    // ----------[ Scopes ]----------

    /**
     * The switch of one domain.
     *
     * @param  Builder<self>  $query
     * @param  string  $domain
     */
    #[Scope]
    protected function forDomain(Builder $query, string $domain): void
    {
        $query->where('domain', $domain);
    }

    /**
     * The switches of these domains.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $domains
     */
    #[Scope]
    protected function forDomains(Builder $query, array $domains): void
    {
        $query->whereIn('domain', $domains);
    }

    /**
     * The switches of the domains that are off.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function switchedOff(Builder $query): void
    {
        $query->where('is_on', false);
    }
}
