<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Reads\Contracts\TextContent;
use App\Deprecated\Support\Text\Dtos\TextVersion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A snapshot of notes whose text can be read but takes no comments. Its text has one version, 1.
 *
 * @property string $id
 * @property int $number
 * @property string $text
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['text'])]
#[Table('module_note_snapshots')]
final class NoteSnapshot extends Model implements LockingModel, Numbered, TextContent
{
    use BuildsJournalQueries;
    use HasNumber;
    use HasUlids;
    use Linkable;

    public function textVersion(string|null $version = null): TextVersion
    {
        return TextVersion::ofOnlyMarkdown($version, 'snapshot', $this->text);
    }

    public static function written(string $text): self
    {
        return self::query()->create(['text' => $text]);
    }
}
