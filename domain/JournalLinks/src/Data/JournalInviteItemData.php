<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An invite in the list of who made it: the chat it opens, until when it works and why it no longer does.
 */
#[TypeScript]
final class JournalInviteItemData extends JournalData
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
     * @param  Carbon  $expiresAt
     * @param  Option<InviteRefusal>  $closed  none for an invite that still works
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly Carbon $expiresAt,
        public readonly Option $closed,
    ) {}

    /**
     * The invite as it stands now.
     */
    public static function fromModel(JournalInvite $invite): self
    {
        return new self($invite->id, $invite->label, $invite->expires_at, $invite->refusal());
    }
}
