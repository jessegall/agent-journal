<?php

declare(strict_types=1);

use App\Engine\Records\RecordReference;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The most records looked up or cleared with one query.
     */
    private const int CHUNK_LIMIT = 500;

    /**
     * Deletes the comments on records that were deleted before their comments went with them. Those on records of a domain
     * that is switched off stay, as those records may still be there.
     */
    public function up(): void
    {
        $idsByType = [];

        $records = DB::table('comments')->select('record')->distinct()->orderBy('record')->lazy(self::CHUNK_LIMIT);

        foreach ($records as $row) {
            $reference = RecordReference::fromText($row->record);
            $idsByType[$reference->type][] = $reference->id;
        }

        foreach ($idsByType as $type => $ids) {
            $this->deleteOfGone($type, $ids);
        }
    }

    /**
     * Deletes the comments on those records of the type that no longer stand in its table.
     *
     * @param  string  $type
     * @param  list<string>  $ids
     */
    private function deleteOfGone(string $type, array $ids): void
    {
        $class = Relation::getMorphedModel($type);

        if ($class === null) {
            return;
        }

        $table = new $class()->getTable();

        foreach (array_chunk($ids, self::CHUNK_LIMIT) as $chunk) {
            $kept = DB::table($table)->whereIn('id', $chunk)->pluck('id')->all();
            $gone = array_map(static fn (string $id): string => "{$type}:{$id}", array_diff($chunk, $kept));

            DB::table('comments')->whereIn('record', $gone)->delete();
        }
    }
};
