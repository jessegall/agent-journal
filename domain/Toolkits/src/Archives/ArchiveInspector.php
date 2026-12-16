<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Data\ArchiveFileData;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Downloads a release archive and checks it: its bytes, that each program asked for is in it, and that it runs on the
 * platform. Nothing of it is run, and nothing but those programs is unpacked, for as long as the check takes.
 */
final readonly class ArchiveInspector
{
    public function __construct(
        private PublicFileDownloader $downloads,
        private ArchiveReaderResolver $readers,
        private ProgramArchitecture $architecture,
        private Filesystem $files,
    ) {}

    /**
     * The programs, each with the digest of its file.
     *
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     * @return list<ArchiveFileData>
     *
     * @throws ArchiveRefused
     */
    public function inspect(string $url, string $sha256, string $platform, array $programs): array
    {
        $scratch = storage_path('app/private/toolkits/archives/'.Str::ulid());
        $archive = "{$scratch}/archive";
        $checked = [];

        try {
            $this->downloads->fetch($url, $sha256, $archive);

            $reader = $this->readers->readerOf($archive);
            $members = $reader->members($archive);

            foreach ($programs as $index => $program) {
                $file = "{$scratch}/program-{$index}";

                if (! array_any($members, static fn ($member): bool => $member->path === $program->member)) {
                    throw ArchiveRefused::missing($program->member, $members);
                }

                $reader->extract($archive, $program->member, $file);

                $this->architecture->assertRunsOn($platform, $file, $program->member);

                $checked[] = $program->withDigest((string) $this->files->hash($file, 'sha256'));
            }

            return $checked;
        } finally {
            $this->files->deleteDirectory($scratch);
        }
    }
}
