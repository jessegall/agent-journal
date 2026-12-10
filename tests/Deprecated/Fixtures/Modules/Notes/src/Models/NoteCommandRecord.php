<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Table('module_note_commands')]
final class NoteCommandRecord extends Model
{
    public $timestamps = false;

    public static function record(string $text): int
    {
        return (int) self::query()->insertGetId(['text' => $text]);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function withoutAudit(Builder $query): void
    {
        $query->whereNot('text', 'like', 'audit %');
    }
}
