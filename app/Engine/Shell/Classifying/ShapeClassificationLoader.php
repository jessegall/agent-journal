<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use Database\Seeders\ShapeClassificationSeeder;
use Database\Seeders\ShapeEmbeddingSeeder;
use Illuminate\Cache\CacheManager;
use Illuminate\Filesystem\Filesystem;

/**
 * Loads the shell's classification database from the files the journal ships, unless it already holds those files;
 * one worker loads at a time.
 */
final readonly class ShapeClassificationLoader
{
    /**
     * How long one worker may hold the load, and how long another waits for it, in seconds.
     */
    private const int LOAD_SECONDS_LIMIT = 300;

    public function __construct(
        private ShapeClassificationSchemaBuilder $schema,
        private Filesystem $files,
        private CacheManager $cache,
        private ShapeEmbeddingSeeder $embeddings,
        private ShapeClassificationSeeder $classifications,
    ) {}

    /**
     * Rebuilds the database and seeds it when the shipped files differ from those it was loaded from.
     */
    public function load(): void
    {
        $this->schema->createDatabaseIfMissing();

        $lock = $this->cache->lock(self::class, self::LOAD_SECONDS_LIMIT);

        $lock->block(self::LOAD_SECONDS_LIMIT, $this->loadWhenChanged(...));
    }

    /**
     * Rebuilds and seeds the database when its stored fingerprint is not that of the shipped files.
     */
    private function loadWhenChanged(): void
    {
        $fingerprint = $this->fingerprint();
        $stored = $this->schema->storedFingerprint();
        $isLoaded = $stored->isDefined() && $stored->get() === $fingerprint;

        if ($isLoaded) {
            return;
        }

        $this->schema->rebuild();

        $this->embeddings->run();
        $this->classifications->run();

        $this->schema->storeFingerprint($fingerprint);
    }

    /**
     * The fingerprint of the shipped files.
     */
    private function fingerprint(): string
    {
        $embeddings = $this->files->hash(resource_path(ShapeEmbeddingSeeder::FILE), 'sha256');
        $classifications = $this->files->hash(resource_path(ShapeClassificationSeeder::FILE), 'sha256');

        return "{$embeddings}:{$classifications}";
    }
}
