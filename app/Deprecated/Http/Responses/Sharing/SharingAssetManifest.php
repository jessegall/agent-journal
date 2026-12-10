<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Sharing;

use App\Deprecated\Sharing\Exceptions\SharedAddressMissing;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\FileJsonInvalid;
use PhpOption\Option;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The files of the public reader's own build, as its manifest lists them: the only files the share listener serves.
 *
 * @deprecated
 */
final readonly class SharingAssetManifest
{
    public const string FOLDER = 'build-sharing';

    private const string STYLESHEET = 'resources/css/sharing.css';

    public function __construct(private FileService $files) {}

    /**
     * The file the sharing manifest lists, served with its type.
     *
     * @throws SharedAddressMissing
     */
    public function fileResponse(string $file): BinaryFileResponse
    {
        if (! $this->isListedAsset($file)) {
            throw SharedAddressMissing::asset($file);
        }

        $type = str_ends_with($file, '.css') ? 'text/css' : 'application/octet-stream';

        $listed = FilePath::in(RootFolder::Project, 'public/'.self::FOLDER.'/'.$file);

        return new BinaryFileResponse($this->files->realPath($listed), 200, ['Content-Type' => $type]);
    }

    /**
     * The built stylesheet's path under the build folder, or null before the reader was built.
     */
    public function stylesheet(): string|null
    {
        $entry = $this->manifest()[self::STYLESHEET] ?? null;

        if ($this->hasAssetFile($entry)) {
            return $entry['file'];
        }

        return null;
    }

    /** @phpstan-assert-if-true =array{file: string} $entry */
    private function hasAssetFile(mixed $entry): bool
    {
        return is_array($entry) && is_string($entry['file'] ?? null);
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $files = [];

        foreach ($this->manifest() as $entry) {
            if (! $this->isAssetEntry($entry)) {
                continue;
            }

            $listed = [
                $entry['file'] ?? null,
                ...(Option::fromArraysValue($entry, 'css')->getOrElse([])),
            ];

            array_push($files, ...array_filter($listed, 'is_string'));
        }

        return $files;
    }

    /**
     * The manifest the build wrote, decoded once while it is unchanged and read again after a new build; none before
     * the reader was built.
     *
     * @return array<array-key, mixed>
     *
     * @throws FileJsonInvalid when the manifest is not JSON
     */
    private function manifest(): array
    {
        $manifest = FilePath::in(RootFolder::Project, 'public/'.self::FOLDER.'/manifest.json');

        if ($this->files->exists($manifest)) {
            return $this->files->readJson($manifest);
        }

        return [];
    }

    private function isListedAsset(string $file): bool
    {
        return in_array($file, $this->files(), true);
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $entry */
    private function isAssetEntry(mixed $entry): bool
    {
        return is_array($entry);
    }
}
