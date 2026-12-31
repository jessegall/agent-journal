<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\SignIns\Enums\SignInOrigin;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelReach;
use Domain\JournalLinks\Enums\TunnelStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A tunnel as it is sent out, without anything of its key.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class JournalTunnelResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $signerActorId
     * @param  Option<string>  $codeActorId
     * @param  string  $provider
     * @param  string  $name
     * @param  Option<string>  $server
     * @param  Option<string>  $keyReference  names the sealed key; it is never sent out
     * @param  bool  $isChosen
     * @param  TunnelStatus  $state
     * @param  Option<string>  $address
     * @param  bool  $isAddressKept
     * @param  Option<string>  $changedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $username
     * @param  Option<string>  $ownAddress
     * @param  bool  $isKeyShared
     * @param  Option<string>  $signedInAt
     * @param  bool  $isTurnedOn
     * @param  Option<TunnelFault>  $fault
     * @param  bool  $isRenamed
     * @param  Option<string>  $closedAt
     * @param  Option<string>  $ownersToldAt
     * @param  bool  $isServiceOn
     * @param  SignInOrigin  $origin
     * @param  Option<string>  $codeDigest  of the code a machine is waited for with; it is never sent out
     * @param  Carbon  $codeExpiresAt
     * @param  int  $machineNumber
     * @param  Option<string>  $printedAddress
     * @param  Option<string>  $seenAt
     * @param  Option<TunnelReach>  $reach
     * @param  Option<string>  $checkedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $signerActorId,
        public readonly Option $codeActorId,
        public readonly string $provider,
        public readonly string $name,
        public readonly Option $server,
        #[Hidden]
        public readonly Option $keyReference,
        public readonly bool $isChosen,
        public readonly TunnelStatus $state,
        public readonly Option $address,
        public readonly bool $isAddressKept,
        public readonly Option $changedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $username,
        public readonly Option $ownAddress,
        public readonly bool $isKeyShared,
        public readonly Option $signedInAt,
        public readonly bool $isTurnedOn,
        public readonly Option $fault,
        public readonly bool $isRenamed,
        public readonly Option $closedAt,
        public readonly Option $ownersToldAt,
        public readonly bool $isServiceOn,
        public readonly SignInOrigin $origin,
        #[Hidden]
        public readonly Option $codeDigest,
        public readonly Carbon $codeExpiresAt,
        public readonly int $machineNumber,
        public readonly Option $printedAddress,
        public readonly Option $seenAt,
        public readonly Option $reach,
        public readonly Option $checkedAt,
    ) {}
}
