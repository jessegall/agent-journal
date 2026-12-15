<?php

declare(strict_types=1);

namespace Domain\Questions\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Questions\Models\Question;
use Override;

/**
 * A question as a card in its chat, waiting for you until it is answered.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockableQuestion implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $questionId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Question::class, $this->questionId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return true;
    }
}
