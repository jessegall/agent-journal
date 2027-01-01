<?php

declare(strict_types=1);

namespace Domain\Demos\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Core\Agents\Messages\OutsideText;
use Domain\Demos\Resources\DemoResource;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Thrown when a demo cannot be made, started or changed.
 */
final class DemoRefused extends DomainRefusal
{
    /**
     * How much of a name out of a commit stands in a refusal.
     */
    private const int SHOWN_LENGTH = 120;

    /**
     * The refusal of another file, service, port or data choice for a demo that exists.
     */
    public static function differs(string $demoId): self
    {
        return new self(
            'demo.differs',
            __('demos.refusals.differs'),
            nextStep: __('demos.refusals.differs_next', ['demo' => $demoId]),
        );
    }

    /**
     * The refusal where the journal has no proxy for demos, as in a cluster.
     */
    public static function notAvailable(): self
    {
        return new self('demo.not_available', __('demos.refusals.not_available'));
    }

    /**
     * The refusal of a project whose Docker is off.
     */
    public static function dockerDisabled(): self
    {
        return new self(
            'demo.docker_disabled',
            __('demos.refusals.docker_disabled'),
            nextStep: __('demos.refusals.docker_disabled_next'),
        );
    }

    /**
     * The refusal of an agent without a ready folder it may write in, or without the right to use Docker.
     */
    public static function noFileAccess(): self
    {
        return new self(
            'demo.no_file_access',
            __('demos.refusals.no_file_access'),
            nextStep: __('demos.refusals.no_file_access_next'),
        );
    }

    /**
     * The refusal of a commit the project does not hold.
     */
    public static function missingCommit(): self
    {
        return new self(
            'demo.missing_commit',
            __('demos.refusals.missing_commit'),
            nextStep: __('demos.refusals.missing_commit_next'),
        );
    }

    /**
     * The refusal of a commit with a link, a submodule or a path outside its folder.
     */
    public static function unsafePath(string $path): self
    {
        return new self(
            'demo.unsafe_path',
            __('demos.refusals.unsafe_path', ['path' => self::shown($path)]),
            nextStep: __('demos.refusals.unsafe_path_next'),
        );
    }

    /**
     * The refusal of a file that is not in the commit.
     */
    public static function missingFile(string $file): self
    {
        return new self(
            'demo.missing_file',
            __('demos.refusals.missing_file', ['file' => $file]),
            nextStep: __('demos.refusals.missing_file_next'),
        );
    }

    /**
     * The refusal of a commit with more files or bytes than a demo may have.
     */
    public static function commitTooLarge(): self
    {
        return new self(
            'demo.commit_too_large',
            __('demos.refusals.commit_too_large'),
            nextStep: __('demos.refusals.commit_too_large_next'),
        );
    }

    /**
     * The refusal of a file of the demo that is over 64 KB.
     */
    public static function fileTooLarge(string $file): self
    {
        return new self(
            'demo.file_too_large',
            __('demos.refusals.file_too_large', ['file' => self::shown($file)]),
            nextStep: __('demos.refusals.file_too_large_next'),
        );
    }

    /**
     * The refusal of a line of the Dockerfile, with its number and why.
     */
    public static function dockerfileLine(int $line, string $reason): self
    {
        return new self(
            'demo.dockerfile',
            __('demos.refusals.dockerfile', [
                'line' => $line,
                'reason' => $reason,
            ]),
            nextStep: __('demos.refusals.dockerfile_next'),
        );
    }

    /**
     * The refusal when the image of the runtime is not installed.
     */
    public static function imageUnavailable(): self
    {
        return new self(
            'demo.image_unavailable',
            __('demos.refusals.image_unavailable'),
            nextStep: __('demos.refusals.image_unavailable_next'),
        );
    }

    /**
     * The refusal of a line of .dockerignore that cannot be applied.
     */
    public static function ignorePattern(int $line): self
    {
        return new self(
            'demo.ignore_pattern',
            __('demos.refusals.ignore_pattern', ['line' => $line]),
            nextStep: __('demos.refusals.ignore_pattern_next'),
        );
    }

    /**
     * The refusal when the disk has too little room.
     */
    public static function diskFull(): self
    {
        return new self('demo.disk_full', __('demos.refusals.disk_full'));
    }

    /**
     * The refusal of a new demo when all demos together take their share of the disk, naming those given.
     *
     * @param  list<DemoResource>  $largest
     * @return self
     */
    public static function noSpace(array $largest): self
    {
        $named = array_map(self::sized(...), $largest);

        return new self(
            'demo.no_space',
            __('demos.refusals.no_space', ['demos' => implode(', ', $named)]),
            nextStep: __('demos.refusals.no_space_next'),
        );
    }

    /**
     * The refusal when the demos at once are all in use.
     */
    public static function noRoom(): self
    {
        return new self('demo.no_room', __('demos.refusals.no_room'));
    }

    /**
     * The refusal of a machine that does not hold a limit.
     */
    public static function missingLimit(string $limit): self
    {
        return new self('demo.missing_limit', __('demos.refusals.missing_limit', ['limit' => $limit]));
    }

    /**
     * The refusal of a project that is missing or not the actor's to manage.
     */
    public static function noProject(): self
    {
        return new self('demo.no_project', __('demos.refusals.no_project'));
    }

    /**
     * The refusal of a change that does not fit what the demo does now.
     */
    public static function wrongState(): self
    {
        return new self('demo.wrong_state', __('demos.refusals.wrong_state'));
    }

    /**
     * A demo with the size of its copy and the page where it is deleted.
     */
    private static function sized(DemoResource $demo): string
    {
        return __('demos.refusals.no_space_demo', [
            'name' => OutsideText::nameOf($demo->name),
            'size' => Number::fileSize($demo->sourceBytes),
            'page' => "/demos/{$demo->slug}",
        ]);
    }

    /**
     * A name out of a commit, on one line and short, so it reads as no words of the journal.
     */
    private static function shown(string $name): string
    {
        $plain = Str::squish((string) preg_replace('/[\p{C}\p{Z}]+/u', ' ', mb_scrub($name)));

        return Str::limit($plain, self::SHOWN_LENGTH);
    }
}
