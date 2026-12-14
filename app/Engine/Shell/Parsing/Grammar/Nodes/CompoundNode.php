<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Dtos\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;
use Override;

/**
 * A command list run as one command, in a subshell ( ... ) or as a group { ...; }, with the redirects that apply to
 * all of it.
 */
final class CompoundNode extends JournalDto implements Node
{
    /**
     * @param  CommandListNode  $body
     * @param  bool  $isSubshell
     * @param  list<Redirect>  $redirects
     */
    public function __construct(
        public readonly CommandListNode $body,
        public readonly bool $isSubshell,
        public readonly array $redirects,
    ) {}

    #[Override]
    public function segments(Join $after): array
    {
        return $this->body->segments($after);
    }

    #[Override]
    public function compoundRedirects(): array
    {
        return [
            ...$this->redirects,
            ...$this->body->compoundRedirects(),
        ];
    }

    #[Override]
    public function isSupported(): bool
    {
        return $this->body->isSupported();
    }
}
