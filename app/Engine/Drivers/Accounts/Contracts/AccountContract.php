<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * An account as others get it: its name, its provider and what its driver reported.
 */
interface AccountContract extends ApiRecord
{
    /**
     * The provider it signs in to.
     */
    public AccountProvider $provider { get; }

    /**
     * The name it goes by.
     */
    public string $label { get; }

    public string $ownerActorId { get; }

    public bool $isForEveryone { get; }

    /**
     * @var list<string>
     */
    public array $userIds { get; }

    /**
     * Whether it is the login on its owner's own machine, which the journal does not hold.
     */
    public bool $isLocal { get; }

    /**
     * The way its driver is reached when it stays open; none while the owner chose none.
     *
     * @var Option<DeliveryMethod>
     */
    public Option $deliveryMethod { get; }

    /**
     * The limits of its subscription, as its driver reported them last.
     *
     * @var list<UsageLimitData>
     */
    public array $usageLimits { get; }

    /**
     * Since when the provider refuses its sign-in; none while it does not.
     *
     * @var Option<string>
     */
    public Option $signInRefusedAt { get; }

    /**
     * When every limit that is used up is free again; now while none is.
     */
    public function freeAt(): CarbonImmutable;
}
