<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the files of a release come from: the list of plugins the journal includes, a folder the owner put in the
 * imports folder, or one exact commit of a Git repository.
 */
#[TypeScript]
enum PluginSourceType: string
{
    use ComparesSelf;

    case Shipped = 'shipped';
    case Folder = 'folder';
    case Git = 'git';

    /**
     * Where the files come from, in a word.
     */
    public function label(): string
    {
        return match ($this) {
            self::Shipped => __('plugins.sources.included'),
            self::Folder => __('plugins.sources.folder'),
            self::Git => __('plugins.sources.git'),
        };
    }
}
