<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Scripts\Data\ScriptExample;
use Domain\Scripts\Exceptions\ScriptInputRefused;

/**
 * @deprecated
 */
final readonly class ScriptExampleLibrary
{
    public function __construct(private FileService $files) {}

    /**
     * @return list<ScriptExample>
     */
    public function all(): array
    {
        $path = FilePath::in(RootFolder::Project, 'domain/Scripts/resources/examples/examples.json');
        $entries = $this->files->readJson($path);

        return array_values(ScriptExample::collect($entries));
    }

    public function find(string $key): ScriptExample
    {
        return $this->findByKey($key) ?? throw ScriptInputRefused::invalidScenario();
    }

    public function findByKey(string $key): ScriptExample|null
    {
        return array_find($this->all(), static fn (ScriptExample $entry): bool => $entry->key === $key);
    }
}
