<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationProvider;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An integration account as it is sent out; the sealed token's reference is never part of it. While the account waits
 * it carries the line that connects it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationAccountResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  IntegrationProvider  $provider
     * @param  IntegrationAccountStatus  $status
     * @param  Option<string>  $login
     * @param  Option<string>  $remoteId
     * @param  Option<string>  $connectCommand
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly IntegrationProvider $provider,
        public readonly IntegrationAccountStatus $status,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $login,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $remoteId,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $connectCommand,
    ) {}

    /**
     * The notice that says the account is disconnected.
     */
    public function disconnectedNotice(): string
    {
        return __('integrations.account_resource.disconnected_notice', ['label' => $this->provider->label()]);
    }
}
