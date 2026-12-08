<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Agents\Exceptions\SessionSettingRefused;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps a session only while it runs; a session that ended is refused as one whose settings can no longer change.
 */
final readonly class LiveAgentSessionScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return 'running';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->running();
    }

    public function missing(ResolverContext $context): Exception
    {
        $sessionId = $context->value(new Bind('sessionId'));

        if (! $this->isSessionIdText($sessionId)) {
            throw EntryValueRefused::unusableValue('string', get_debug_type($sessionId));
        }

        return SessionSettingRefused::sessionEnded($sessionId);
    }

    protected static function conventionalPath(): string
    {
        return 'sessionId';
    }

    /** @phpstan-assert-if-true string $sessionId */
    private function isSessionIdText(mixed $sessionId): bool
    {
        return is_string($sessionId);
    }
}
