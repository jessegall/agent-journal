<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account as it is sent out.
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class AccountResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly AccountProvider $provider,
        public readonly string $label,
    ) {}

    /**
     * The notice shown once the account is connected.
     */
    public function connectedNotice(): string
    {
        return __('core.engine.drivers.accounts.resource.connected_notice', ['label' => $this->label]);
    }
}
