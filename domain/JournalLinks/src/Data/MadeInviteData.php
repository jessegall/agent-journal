<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Illuminate\Support\Carbon;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new invite with its link, which is given this once and never again.
 */
#[TypeScript]
final class MadeInviteData extends JournalData
{
    /**
     * The address that withdraws the invite.
     */
    #[Computed]
    public string $withdrawHref {
        get => ReaderActionAddress::of(WithdrawJournalInviteCommand::class, $this->id, [
            'notice' => __('journal-links.invite.withdrawn'),
        ]);
    }

    /**
     * @param  string  $id
     * @param  string  $label
     * @param  string  $link
     * @param  Carbon  $expiresAt
     * @param  bool  $isTemporary  whether the link stops working once the tunnel starts again
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        #[SensitiveParameter]
        public readonly string $link,
        public readonly Carbon $expiresAt,
        public readonly bool $isTemporary,
    ) {}
}
