<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Tests\Support\RecordedDocker;

/**
 * Turns the world of a script into a machine whose k3s runs without Docker: a docker that does not answer, a BuildKit
 * that is downloaded already, and a k3s that notes the images it is given.
 */
final readonly class WorldWithoutDocker
{
    /**
     * A k3s that prints a config and notes what else it was asked.
     */
    private const string K3S = <<<'SH'
        #!/bin/sh
        if [ "$1" = kubectl ]; then echo "apiVersion: v1"; exit 0; fi
        echo "k3s $*" >> "$HOME/calls"
        SH;

    /**
     * A buildctl that notes each build, and writes the image where it was asked to.
     */
    private const string BUILDCTL = <<<'SH'
        #!/bin/sh
        shift 2
        [ "$1" = build ] || exit 0
        echo "buildctl $*" >> "$HOME/calls"
        for argument; do last=$argument; done
        : > "${last##*dest=}"
        SH;

    private function __construct(private RecordedDocker $world) {}

    /**
     * Takes Docker out of the world.
     */
    public static function of(RecordedDocker $world): self
    {
        $world->addExecutable('docker', "#!/bin/sh\nexit 1\n");
        $world->addExecutable('k3s', self::K3S);
        $world->addExecutable('sudo', "#!/bin/sh\nexec \"\$@\"\n");

        $programs = "{$world->home}/build/buildkit-v0.35.2/bin";

        File::ensureDirectoryExists($programs);
        File::put("$programs/buildkitd", "#!/bin/sh\nexec sleep 60\n");
        File::put("$programs/buildctl", self::BUILDCTL);
        File::chmod("$programs/buildkitd", 0755);
        File::chmod("$programs/buildctl", 0755);

        return new self($world);
    }

    /**
     * What the scripts are told so they keep BuildKit in the world.
     *
     * @return array<string, string>
     */
    public function settings(): array
    {
        return ['JOURNAL_BUILD_STORE' => "{$this->world->home}/build"];
    }

    /**
     * The images k3s was given and told to keep, by the names BuildKit was told to give them.
     *
     * @return list<string>
     */
    public function images(): array
    {
        preg_match_all('#name=docker\.io/([^,]+),#', $this->calls(), $names);

        return array_values(array_filter($names[1], $this->isKept(...)));
    }

    /**
     * Whether k3s took the image in and was told to keep it.
     */
    private function isKept(string $image): bool
    {
        $label = "k3s ctr images label docker.io/$image io.cri-containerd.pinned=pinned";

        return str_contains($this->calls(), 'k3s ctr images import') && str_contains($this->calls(), $label);
    }

    /**
     * Whether nothing of a build is left but BuildKit and its cache.
     */
    public function isTidy(): bool
    {
        return File::glob("{$this->world->home}/build/build.*") === [];
    }

    /**
     * @return string
     */
    private function calls(): string
    {
        return (string) @file_get_contents("{$this->world->home}/calls");
    }
}
