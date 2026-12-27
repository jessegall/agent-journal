<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Support\RecordedDocker;

/**
 * A mock of GitHub with one private repository, which it only shows to who signs in with the made-up key. It answers
 * each curl of the world to that repository, and passes any other on to the machine's own.
 */
final readonly class PrivateGithub
{
    /**
     * The address of the private repository.
     */
    public const string ADDRESS = 'https://github.com/acme/journal';

    /**
     * The key it takes, which opens nothing outside the test.
     */
    private const string KEY = 'made-up-github-key';

    /**
     * A curl that refuses the private repository without the key on its standard input, as GitHub does.
     */
    private const string CURL = <<<'SH'
        #!/bin/sh
        case "$*" in *acme/journal*) ;; *) exec @CURL@ "$@" ;; esac
        printf 'curl %s\n' "$*" >> "$HOME/calls-to-github"
        login= output= shows_code= address=
        while [ "$#" -gt 0 ]; do
            case $1 in
                -K) login=$(cat); shift ;;
                -o) output=$2; shift ;;
                -w) shows_code=yes; shift ;;
                https://*) address=$1 ;;
            esac
            shift
        done
        if [ "$login" != 'user = "x-access-token:@KEY@"' ]; then
            [ -z "$shows_code" ] || printf 404
            exit 22
        fi
        case $address in
            https://api.github.com/repos/acme/journal/tarball/version-6)
                cp "$HOME/repository/archive/refs/heads/version-6.tar.gz" "$output" ;;
            https://github.com/acme/journal/git-upload-pack) cat "$HOME/git-reply" ;;
            *) exit 22 ;;
        esac
        SH;

    /**
     * A docker whose journal has the key, and which notes that an image build was given it.
     */
    private const string DOCKER = <<<'SH'
        #!/bin/sh
        [ "$*" != "compose exec -T app php artisan journal:github-key" ] || { echo '@KEY@'; exit 0; }
        [ "$*" != "compose build" ] || [ "${JOURNAL_GITHUB_KEY:-}" != '@KEY@' ] || : > "$HOME/build-had-the-key"
        exec "$HOME/recorded/docker" "$@"
        SH;

    private Filesystem $files;

    private function __construct(private RecordedDocker $world)
    {
        $this->files = new Filesystem();
    }

    /**
     * Puts the private repository in reach of the world.
     */
    public static function in(RecordedDocker $world): self
    {
        $github = new self($world);
        $curl = str_replace('@CURL@', (string) readlink("{$world->home}/bin/curl"), self::CURL);

        $github->addProgram('curl', $curl);

        return $github;
    }

    /**
     * Has the journal keep the key, as when an owner connected GitHub.
     */
    public function connectJournal(): void
    {
        $this->noteBuilds();
    }

    /**
     * Signs GitHub's own command in on the machine.
     */
    public function signInCommand(): void
    {
        $this->addProgram('gh', "#!/bin/sh\n[ \"$*\" = 'auth token' ] && echo '@KEY@'\n");
        $this->noteBuilds();
    }

    /**
     * Has the repository reply to a look at its branch with these lines of git.
     */
    public function replyWith(string $reply): void
    {
        $this->files->put("{$this->world->home}/git-reply", $reply);
    }

    /**
     * Whether an image build was given the key.
     */
    public function hasBuiltWithKey(): bool
    {
        return $this->files->exists("{$this->world->home}/build-had-the-key");
    }

    /**
     * Every file of the world that holds the key, the notes of each command line included, beside the programs of the
     * mock itself.
     *
     * @return list<string>
     */
    public function filesWithKey(): array
    {
        $search = new Process(['grep', '-rlF', self::KEY, '.'], $this->world->home);
        $search->run();

        // The programs of the mock hold the key, so a search that finds none did not look.
        if (! $search->isSuccessful()) {
            throw new RuntimeException("The search for the key failed: {$search->getErrorOutput()}");
        }

        $files = array_map(static fn (string $line): string => substr($line, 2), explode("\n", trim($search->getOutput())));

        return array_values(array_filter(
            $files,
            static fn (string $file): bool => $file !== '' && ! str_starts_with($file, 'bin/'),
        ));
    }

    /**
     * Whether what a script printed holds the key.
     */
    public static function isKeyIn(string $printed): bool
    {
        return str_contains($printed, self::KEY);
    }

    /**
     * Puts the docker of the mock before the recorded one.
     */
    private function noteBuilds(): void
    {
        $recorded = "{$this->world->home}/recorded";

        $this->files->ensureDirectoryExists($recorded);

        if ($this->files->exists("{$this->world->home}/bin/docker")) {
            $this->files->copy("{$this->world->home}/bin/docker", "{$recorded}/docker");
            $this->files->chmod("{$recorded}/docker", 0755);
        }

        $this->addProgram('docker', self::DOCKER);
    }

    /**
     * Puts a program with the key filled in on the world's PATH.
     */
    private function addProgram(string $name, string $script): void
    {
        $this->world->addExecutable($name, str_replace('@KEY@', self::KEY, $script));
    }
}
