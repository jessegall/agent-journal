<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;

/**
 * @property string $id
 * @property string $skill_revision_id
 * @property bool $is_retirement
 * @property CarbonImmutable|null $published_at
 *
 * @mixin \Eloquent
 */
final class SkillRefreshRequest extends JournalModel
{
    private const int PUBLICATION_BATCH_LIMIT = 500;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_retirement' => 'boolean', 'published_at' => 'immutable_datetime'];
    }

    public static function forRevision(SkillRevision $revision): void
    {
        self::record($revision, false);
    }

    public static function forRetirement(SkillRevision $revision): void
    {
        self::record($revision, true);
    }

    private static function record(SkillRevision $revision, bool $isRetirement): void
    {
        $request = new self;
        $request->skill_revision_id = $revision->id;
        $request->is_retirement = $isRetirement;
        $request->saveAndAssert();
    }

    /** @param list<string> $requestIds */
    public static function publish(array $requestIds, CarbonImmutable $at): void
    {
        self::query()->whereKey($requestIds)->whereNull('published_at')->update(['published_at' => $at]);
    }

    /** @return list<string> */
    public static function pendingIds(): array
    {
        $ids = self::query()
            ->whereNull('published_at')
            ->orderBy('id')
            ->limit(self::PUBLICATION_BATCH_LIMIT)
            ->pluck('id');

        return array_values($ids->all());
    }
}
