<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\RawRows;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Fixtures\ModelWrites\Models\Concerns\PrunesEveryRecord;
use Tests\Fixtures\ModelWrites\Models\ForeignWriterChanged;
use Tests\Fixtures\ModelWrites\Models\SelfRecordWriter;

/**
 * A model that writes outside its own row in every form the check reports.
 *
 * @property string $name
 */
final class ForeignWriter extends Model
{
    use PrunesEveryRecord;

    public static function renameOldest(string $name): void
    {
        $oldest = self::query()->oldest()->firstOrFail();
        $oldest->name = $name;
        $oldest->save();
    }

    public function closeChildren(): void
    {
        $this->children()->update(['closed' => true]);
    }

    /**
     * @param  list<string>  $ids
     */
    public function tag(array $ids): void
    {
        $this->tags()->attach($ids);
    }

    public static function forgetClosed(): void
    {
        self::query()->where('closed', true)->delete();
    }

    public function logDirectly(): void
    {
        DB::table('logs')->insert(['writer_id' => $this->id]);
    }

    public function addChild(): void
    {
        SelfRecordWriter::create('child');
    }

    public function announce(): void
    {
        Container::getInstance()->make(Dispatcher::class)->dispatch(new ForeignWriterChanged());
    }

    public function announceByHelper(): void
    {
        event(new ForeignWriterChanged());
    }

    public function callByName(string $method): void
    {
        $this->{$method}();
    }

    public function export(): void
    {
        $this->runExport();
    }

    /**
     * @return HasMany<SelfRecordWriter, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(SelfRecordWriter::class);
    }

    /**
     * @return BelongsToMany<SelfRecordWriter, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(SelfRecordWriter::class);
    }

    private function runExport(): void
    {
        new Process(['true'])->run();
    }
}
