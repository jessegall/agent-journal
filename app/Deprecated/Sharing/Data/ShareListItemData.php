<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Models\Share;
use Carbon\CarbonImmutable;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One share or proposal in the owner's list: its number, state, root, gateway and deadline, never its address.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareListItemData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly ShareStatus $status,
        public readonly string $rootType,
        #[Ulid]
        public readonly string $rootId,
        public readonly string|null $gatewayKey,
        public readonly CarbonImmutable $expiresAt,
        public readonly bool $isProposal,
    ) {}

    /**
     * @param  array<string, string>  $gatewayKeys  the gateway key of each configuration, by id
     */
    public static function fromShare(Share $share, array $gatewayKeys): self
    {
        $shareResource = $share->asResource();
        $gateway = Option::fromArraysValue($gatewayKeys, $shareResource->shareGatewayConfigurationId)->getOrElse(null);

        return new self(
            $shareResource->id,
            $shareResource->number,
            $shareResource->status,
            $shareResource->rootType,
            $shareResource->rootId,
            $gateway,
            $shareResource->expiresAt,
            $shareResource->status === ShareStatus::Proposed,
        );
    }
}
