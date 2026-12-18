<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * No image holds an agent's instructions or skills, and only a driver's own image holds configuration, copied from its
 * own folder under .docker/drivers. Each fault is "path:line:text" under its rule: "buildkit", "instruction" or
 * "configuration".
 *
 * @extends CodeValidator<array{rule: string, location: string}>
 */
final readonly class ImageInstructionValidator extends CodeValidator
{
    /**
     * A step only BuildKit runs: the agents' Docker builds agent images through the Engine API's classic builder.
     */
    public const string BUILDKIT_STEP = '~^\s*(?:(?:COPY|ADD)\b.*--(?:chmod|link)\b'
        .'|RUN\b.*--mount=)~mi';

    /**
     * A COPY or ADD of instructions or skills: any Markdown file, which covers every program's instruction files and
     * their overrides, a skills folder or an instructions folder.
     */
    public const string INSTRUCTION_COPY = '~^\s*(?:COPY|ADD)\b.*'
        .'(?:\.md\b|/skills\b|instructions)~mi';

    /**
     * A COPY or ADD of a configuration file: settings, JSON, TOML, YAML, INI or environment files. The package lists an
     * install reads (composer.json, package.json and their locks) are packages, not settings.
     */
    public const string CONFIGURATION_COPY = '~^\s*(?:COPY|ADD)\b'
        .'(?!.*\b(?:composer|package(?:-lock)?)\.(?:json|lock)\b)'
        .'.*(?:\.json|\.toml|\.ya?ml|\.ini|\.conf|\.env|settings)\b~mi';

    /**
     * The folder whose families each declare their driver image, the only place configuration may be copied from.
     */
    /**
     * The recipes an agent image is built from: a driver's, and a domain's install step under its resources.
     */
    public const string AGENT_IMAGE_RECIPE = '#^(?:app/Drivers/(?:[^/]+/)?resources|domain/[^/]+/resources/steps/.+)/Dockerfile$#';

    /**
     * The driver folders.
     */
    private const string DRIVER_FOLDERS = '.docker/drivers/';

    /**
     * The folder of the journal's own PHP settings, which the app image copies into PHP's settings folder.
     */
    private const string PHP_SETTINGS_FOLDER = '.docker/app/php/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'image-instructions:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'Dockerfile',
            '*.sh',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ['.docker', 'app/Drivers', 'domain']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $isBuildFile = self::regexMatch('#^\.docker/#', $relative) === 1;
        $isAgentImage = self::regexMatch(self::AGENT_IMAGE_RECIPE, $relative) === 1;
        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $location = $relative.':'.($index + 1).':'.trim($line);

            if ($isAgentImage && self::regexMatch(self::BUILDKIT_STEP, $line) === 1) {
                $faults[] = [
                    'rule' => 'buildkit',
                    'location' => $location,
                ];
            }

            if (! $isBuildFile) {
                continue;
            }

            if (self::regexMatch(self::INSTRUCTION_COPY, $line) === 1) {
                $faults[] = [
                    'rule' => 'instruction',
                    'location' => $location,
                ];
            }

            $isConfiguration = self::regexMatch(self::CONFIGURATION_COPY, $line) === 1;

            if ($isConfiguration && ! self::isDriverFolderCopy($location) && ! self::isPhpSettingsCopy($location)) {
                $faults[] = [
                    'rule' => 'configuration',
                    'location' => $location,
                ];
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Keep instructions, skills and configuration out of every image but a driver\'s own.';
    }

    /**
     * Whether a found copy is a driver's Dockerfile copying from its own folder: no source escapes it or is named
     * from the root.
     */
    public static function isDriverFolderCopy(string $found): bool
    {
        [$file, , $line] = explode(':', $found, 3);
        $isDriverDockerfile = str_starts_with($file, self::DRIVER_FOLDERS) && str_ends_with($file, '/Dockerfile');
        $words = self::regexSplit('/\s+/', $line);
        $sources = array_slice(array_filter($words, fn (string $word) => ! str_starts_with($word, '--')), 1, -1);

        $isOutside = fn (string $source) => str_contains($source, '..') || str_starts_with($source, '/');

        return $isDriverDockerfile && array_filter($sources, $isOutside) === [];
    }

    /**
     * Whether a found copy only brings the journal's own PHP settings from their folder, none escaping it.
     */
    public static function isPhpSettingsCopy(string $found): bool
    {
        [, , $line] = explode(':', $found, 3);
        $sources = array_slice(self::regexSplit('/\s+/', $line), 1, -1);
        $settings = array_filter($sources, self::isPhpSettingsFile(...));

        return $sources !== [] && count($settings) === count($sources);
    }

    /**
     * @param  string  $source
     * @return bool
     */
    private static function isPhpSettingsFile(string $source): bool
    {
        $isInFolder = str_starts_with($source, self::PHP_SETTINGS_FOLDER) && ! str_contains($source, '..');

        return $isInFolder && str_ends_with($source, '.ini');
    }

    // ----------[ Tests ]----------

    /**
     * No image holds an agent's instructions or skills, and only a driver's own image holds configuration, copied from its
     * own folder under .docker/drivers: every other image holds programs and packages only. Every Dockerfile and
     * build script under .docker is read, so a new one is judged without being listed.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_no_agent_image_step_needs_buildkit_which_the_agents_docker_builds_without(): void
            {
                $this->assertNoResults($this->faultPlacesOf('buildkit'));
            }

            public function test_a_domain_s_install_step_is_judged_as_an_agent_image_recipe(): void
            {
                $this->assertMatchesRegularExpression(ImageInstructionValidator::AGENT_IMAGE_RECIPE, 'domain/Toolkits/resources/steps/search-tools/a3f1/Dockerfile');
                $this->assertMatchesRegularExpression(ImageInstructionValidator::AGENT_IMAGE_RECIPE, 'app/Drivers/Claude/resources/Dockerfile');
                $this->assertDoesNotMatchRegularExpression(ImageInstructionValidator::AGENT_IMAGE_RECIPE, 'domain/Toolkits/resources/Dockerfile');
            }

            public function test_no_image_build_copies_an_agents_instructions_or_skills(): void
            {
                $this->assertNoResults($this->faultPlacesOf('instruction'));
            }

            public function test_a_copy_of_any_programs_instruction_file_is_an_instruction_copy(): void
            {
                foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
                    $format = $provider->instructionFiles();

                    foreach ([
                        ...$format->files,
                        ...$format->privateFiles,
                    ] as $name) {
                        $line = "COPY {$name} /home/agent/";

                        $this->assertMatchesRegularExpression(ImageInstructionValidator::INSTRUCTION_COPY, $line);
                    }
                }
            }

            public function test_no_image_build_but_a_drivers_copies_a_configuration_file(): void
            {
                $this->assertNoResults($this->faultPlacesOf('configuration'));
            }

            public function test_a_driver_folder_can_copy_its_configuration_but_none_from_outside_it(): void
            {
                $codex = '.docker/drivers/codex/Dockerfile:9:';

                $this->assertSame(
                    [
                        true,
                        false,
                        false,
                    ],
                    [
                        ImageInstructionValidator::isDriverFolderCopy($codex.'COPY --chmod=0444 hooks.json config.toml /etc/codex/'),
                        ImageInstructionValidator::isDriverFolderCopy($codex.'COPY ../claude-code/settings.json /etc/codex/'),
                        ImageInstructionValidator::isDriverFolderCopy('.docker/agent/Dockerfile:9:COPY config.toml /etc/codex/'),
                    ],
                );
            }

            public function test_only_php_settings_from_the_app_folder_pass(): void
            {
                $dockerfile = '.docker/app/Dockerfile:39:';

                $this->assertSame(
                    [
                        true,
                        false,
                        false,
                    ],
                    [
                        ImageInstructionValidator::isPhpSettingsCopy($dockerfile.'COPY .docker/app/php/opcache.ini $PHP_INI_DIR/conf.d/journal.ini'),
                        ImageInstructionValidator::isPhpSettingsCopy($dockerfile.'COPY .docker/app/php/../../agent/settings.json /etc/'),
                        ImageInstructionValidator::isPhpSettingsCopy($dockerfile.'COPY resources/agents/settings.ini /etc/'),
                    ],
                );
            }

            /**
             * The locations the validator found under one rule.
             *
             * @param  string  $rule
             * @return list<string>
             */
            private function faultPlacesOf(string $rule): array
            {
                $found = array_filter(
                    CodeValidatorRegistry::findingsOf(ImageInstructionValidator::class),
                    fn (array $fault) => $fault['rule'] === $rule,
                );

                return array_column($found, 'location');
            }
        };
    }
}
