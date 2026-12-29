<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Models\Extension;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes an extension whose installed version left tables behind.
 */
trait SeedsExtensionData
{
    use SeedsExtensions;

    /**
     * Keeps the extension of the key with what its installed version declares, and makes each of its tables with rows.
     *
     * @param  string  $key
     * @param  ExtensionFacts  $facts
     * @param  array<string, int>  $rows  how many rows each table gets
     * @return Extension
     */
    private function extensionWithData(string $key, ExtensionFacts $facts, array $rows): Extension
    {
        $this->keptVersion($key, $facts);

        foreach ($rows as $table => $amount) {
            $this->tableWithRows($table, $amount);
        }

        $extension = Extension::query()->forPackage("acme/{$key}")->firstOrFail();

        return $extension->keepInstalled($facts);
    }

    /**
     * @return void
     */
    #[WritesRecords('rows in a table of a made-up extension, which no command writes')]
    private function tableWithRows(string $table, int $amount): void
    {
        Schema::create($table, static fn (Blueprint $blueprint) => $blueprint->id());

        foreach (range(1, $amount) as $number) {
            DB::table($table)->insert(['id' => $number]);
        }
    }
}
