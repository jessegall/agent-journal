<?php

declare(strict_types=1);

namespace App\Engine\Storage\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the journal takes room on the disk with, in the order the page lists it.
 */
#[TypeScript]
enum StorageKind: string
{
    use ComparesSelf;
    case AgentCopies = 'agent-copies';
    case CleanCopies = 'clean-copies';
    case Chats = 'chats';
    case Images = 'images';
    case BuildCache = 'build-cache';
    case Volumes = 'volumes';
    case Backups = 'backups';
    case PreviousVersions = 'previous-versions';
    case Database = 'database';

    /**
     * The kinds that can be made again, in the order they are cleared.
     *
     * @return list<self>
     */
    public static function clearingOrder(): array
    {
        return [self::BuildCache, self::Images, self::CleanCopies, self::PreviousVersions, self::Volumes];
    }

    /**
     * What the kind is called.
     */
    public function label(): string
    {
        return match ($this) {
            self::AgentCopies => __('core.engine.storage.kind.agent_copies'),
            self::CleanCopies => __('core.engine.storage.kind.clean_copies'),
            self::Chats => __('core.engine.storage.kind.chats'),
            self::Images => __('core.engine.storage.kind.images'),
            self::BuildCache => __('core.engine.storage.kind.build_cache'),
            self::Volumes => __('core.engine.storage.kind.volumes'),
            self::Backups => __('core.engine.storage.kind.backups'),
            self::PreviousVersions => __('core.engine.storage.kind.previous_versions'),
            self::Database => __('core.engine.storage.kind.database'),
        };
    }
}
