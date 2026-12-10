<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Share\SharePageLayout;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\Share\Resolvers\ShareDetailsDataResolver;
use App\Deprecated\Http\View\Sharing\ShareDetailsView;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share at its Share tab, the share's own address: its state, record, gateway, end and members.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareDetailsPage extends SharePageLayout implements ChildPage
{
    public const string ROUTE = 'sharing.share';

    #[DataResolver(ShareDetailsDataResolver::class)]
    public ClosureLazy|ShareDetailsView $details;

    public static function key(): string
    {
        return 'share';
    }

    public static function label(): string
    {
        return 'Share';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 0;
    }

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }
}
