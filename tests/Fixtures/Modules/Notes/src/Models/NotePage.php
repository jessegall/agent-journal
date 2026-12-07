<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Models;

use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Numbered;
use App\Records\Reads\Contracts\TextContent;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\HasNumber;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Text\Dtos\TextVersion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * A page of notes with text in one version, which takes comments about the whole page or a place in its text. Its text
 * has one version, 1.
 *
 * @property string $id
 * @property int $number
 * @property string $text
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['text'])]
#[Table('module_note_pages')]
#[UsePolicy(NoteWorkPolicy::class)]
final class NotePage extends Model implements Commentable, Numbered, TextContent, LockingModel
{
    use BuildsJournalQueries;
    use HasNumber;
    use HasUlids;
    use Linkable;

    public function textVersion(string|null $version = null): TextVersion
    {
        return TextVersion::ofOnlyMarkdown($version, 'page', $this->text);
    }

    public static function written(string $text): self
    {
        return self::query()->create(['text' => $text]);
    }
}
