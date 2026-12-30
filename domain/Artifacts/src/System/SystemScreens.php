<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactLimits;

/**
 * Reads which still screens a new version of a design system has: each page of it and the preview of each component.
 */
final readonly class SystemScreens
{
    private const int WIDTH = 960;

    private const int HEIGHT = 400;

    private const int HEIGHT_LIMIT = 20_000;

    private const string CARD_HEIGHT = '/\A\s*<!--\s*@dsCard\b[^>]*?\bheight=(\d{1,5})\b/';

    public function __construct(
        private ArtifactDisk $disk,
        private SystemContent $content,
        private RulesText $rules,
    ) {}

    /**
     * A plan for each page and then each preview; refused when the rules, the values or the stylesheet are not there
     * or are not taken.
     *
     * @param  array<string, string>  $digests  the digest of each file of the version, by its name
     * @param  array<string, HeldUpload>  $sent  the files of this publish, by their names
     * @return list<ScreenPlan>
     */
    public function plan(array $digests, array $sent): array
    {
        self::assertNeeded($digests);

        $this->assertTaken($digests, $sent);

        $types = [];

        foreach (array_keys($digests) as $name) {
            foreach (ArtifactFileType::ofName($name, ArtifactType::System) as $type) {
                $types[$name] = $type;
            }
        }

        $shared = array_filter(
            $digests,
            static fn (string $name): bool => in_array(
                $types[$name] ?? null,
                [ArtifactFileType::Tokens, ArtifactFileType::Bundle, ArtifactFileType::Font],
                true,
            ),
            ARRAY_FILTER_USE_KEY,
        );

        ksort($shared);

        $pages = array_keys(
            array_filter($types, static fn (ArtifactFileType $type): bool => $type->is(ArtifactFileType::Page)),
        );

        $screens = [];

        foreach ($pages as $page) {
            $screens[$page] = [basename($page, '.html'), $page];
        }

        foreach ($this->content->componentsOf(array_keys($digests)) as $component) {
            $preview = "components/{$component}/preview.html";

            if (array_key_exists($preview, $digests)) {
                $screens[$component] = [$component, $preview];
            }
        }

        $plans = [];

        foreach ($screens as $name => [$title, $file]) {
            $height = $this->heightOf($digests[$file], Option::fromValue($sent[$file] ?? null));
            $source = json_encode([$digests[$file], $shared, self::WIDTH, $height], JSON_THROW_ON_ERROR);
            $sourceDigest = hash('sha256', $source);

            $plans[] = new ScreenPlan((string) $name, $title, self::WIDTH, $height, count($plans), $sourceDigest);
        }

        return $plans;
    }

    /**
     * Refuses a version that lacks its rules, its values or its one stylesheet.
     *
     * @param  array<string, string>  $digests
     */
    private static function assertNeeded(array $digests): void
    {
        foreach (['README.md', 'tokens.json'] as $needed) {
            if (! array_key_exists($needed, $digests)) {
                throw ArtifactRefused::systemFileMissing($needed);
            }
        }

        if (array_key_exists('bundle.css', $digests) === array_key_exists('components/bundle.css', $digests)) {
            throw ArtifactRefused::systemFileMissing('bundle.css');
        }
    }

    /**
     * Refuses rules or values that a person or an agent could not be given as they are.
     *
     * @param  array<string, string>  $digests
     * @param  array<string, HeldUpload>  $sent
     */
    private function assertTaken(array $digests, array $sent): void
    {
        $name = SystemContent::RULES_FILE;
        $rules = $this->textOf($digests[$name], Option::fromValue($sent[$name] ?? null));

        foreach ($this->rules->faultIn($rules) as $fault) {
            throw ArtifactRefused::systemRules($fault);
        }

        $sheet = array_key_exists('bundle.css', $digests) ? 'bundle.css' : 'components/bundle.css';
        $css = $this->textOf($digests[$sheet], Option::fromValue($sent[$sheet] ?? null));

        if (strlen($css) > ArtifactLimits::BUNDLE_BYTE_LIMIT) {
            throw ArtifactRefused::fileTooLarge($sheet, ArtifactLimits::BUNDLE_BYTE_LIMIT, strlen($css));
        }

        if ($this->content->piecesOf($css)->isEmpty()) {
            throw ArtifactRefused::systemBundle($sheet);
        }

        $tokens = $this->textOf($digests['tokens.json'], Option::fromValue($sent['tokens.json'] ?? null));

        foreach (SystemTokens::faultIn($tokens) as $fault) {
            throw ArtifactRefused::systemTokens($fault);
        }
    }

    /**
     * The text of a file of the version, as sent now or as kept.
     *
     * @param  string  $digest
     * @param  Option<HeldUpload>  $held
     * @return string
     */
    private function textOf(string $digest, Option $held = new None()): string
    {
        return $held->map(fn (HeldUpload $file): string => $this->disk->readHeld($file->held))
            ->getOrCall(fn (): string => $this->disk->read($digest));
    }

    /**
     * The height the first line of the file asks for, or the one every preview gets.
     *
     * @param  string  $digest
     * @param  Option<HeldUpload>  $held
     * @return int
     */
    private function heightOf(string $digest, Option $held = new None()): int
    {
        $text = $this->textOf($digest, $held);

        if (preg_match(self::CARD_HEIGHT, $text, $found) !== 1 || (int) $found[1] === 0) {
            return self::HEIGHT;
        }

        return min(self::HEIGHT_LIMIT, (int) $found[1]);
    }
}
