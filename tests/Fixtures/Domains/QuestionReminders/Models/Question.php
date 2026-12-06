<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\QuestionReminders\Models;

use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\JournalBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A question an agent asked: answered or not, and when it was reminded, at most once.
 *
 * @property string $id
 * @property string $text
 * @property bool $answered
 * @property CarbonImmutable|null $reminded_at
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['text'])]
#[Table('reminder_questions')]
final class Question extends Model implements LockingModel
{
    use BuildsJournalQueries;
    use HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answered' => 'boolean',
            'reminded_at' => 'immutable_datetime',
        ];
    }

    public static function findLockedById(string $id): self
    {
        return self::locked()->whereKey($id)->firstOrFail();
    }

    public function answer(): void
    {
        $this->answered = true;
        $this->save();
    }

    public function isWaiting(): bool
    {
        return ! $this->answered && $this->reminded_at === null;
    }

    public function remindAt(CarbonImmutable $time): void
    {
        $this->reminded_at = $time;
        $this->save();
    }

    public static function request(string $text): self
    {
        return self::query()->create(['text' => $text]);
    }
}
