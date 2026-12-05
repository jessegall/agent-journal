<?php

declare(strict_types=1);

namespace App\Http\Pages\Share;

use App\Http\Layouts\Share\SharePageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\Share\Resolvers\ShareAuditResolver;
use App\Sharing\Data\ShareAuditData;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share at its Audit tab: one page of what was done through it, newest first.
 */
#[TypeScript]
final class ShareAuditPage extends SharePageLayout implements ChildPage
{
    public const string ROUTE = 'sharing.share-audit';

    #[Resolver(ShareAuditResolver::class)]
    public ClosureLazy|ShareAuditData $audit;

    public static function key(): string
    {
        return 'audit';
    }

    public static function label(): string
    {
        return 'Audit';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 10;
    }

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }
}
