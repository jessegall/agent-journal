<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Code\CodeDomain;
use Domain\Code\Contracts\SharedChats;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Override;

/**
 * The chats shared with another journal, as the code editor reads them.
 */
#[RequiresOptionalDomain(CodeDomain::class)]
final readonly class SharedEditorChats implements SharedChats
{
    public function __construct(private LinkedJournalsCache $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ids(): array
    {
        if (! $this->links->isAnyLinked()) {
            return [];
        }

        return JournalLink::query()->notEnded()->textsOf('inbox_id');
    }
}
