<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Share\SharePageLayout;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\Share\Resolvers\ShareAuditDataResolver;
use App\Deprecated\Sharing\Data\ShareAuditData;
use Inertia\ScrollProp;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share at its Audit tab: one page of what was done through it, newest first.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareAuditPage extends SharePageLayout implements ChildPage
{
    public const string ROUTE = 'sharing.share-audit';

    /**
     * @var ScrollProp<ShareAuditData>|ShareAuditData
     */
    #[DataResolver(ShareAuditDataResolver::class, scrollIdentity: 'id')]
    public ScrollProp|ShareAuditData $audit;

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
