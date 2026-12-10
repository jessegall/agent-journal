<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ImageInstructionValidator;

/**
 * No image holds an agent's instructions or skills, and only a driver's own image holds configuration, copied from its
 * own folder under .docker/drivers: every other image holds programs and packages only. Every Dockerfile and
 * build script under .docker is read, so a new one is judged without being listed.
 */
final class ImageInstructionsTest extends TestCase
{
    public function test_no_agent_image_step_needs_buildkit_which_the_agents_docker_builds_without(): void
    {
        $this->assertNoResults($this->faultPlacesOf('buildkit'));
    }

    public function test_a_buildkit_step_is_caught(): void
    {
        $chmodCopy = 'COPY --chmod=0444 hooks.json /etc/codex/';
        $chownCopy = 'COPY --chown=agent:agent config.toml /home/agent/.codex/';

        $this->assertSame(1, preg_match(ImageInstructionValidator::BUILDKIT_STEP, $chmodCopy));
        $this->assertSame(0, preg_match(ImageInstructionValidator::BUILDKIT_STEP, $chownCopy));
    }

    public function test_no_image_build_copies_an_agents_instructions_or_skills(): void
    {
        $this->assertNoResults($this->faultPlacesOf('instruction'));
    }

    public function test_no_image_build_but_a_drivers_copies_a_configuration_file(): void
    {
        $this->assertNoResults($this->faultPlacesOf('configuration'));
    }

    public function test_a_driver_folder_can_copy_its_configuration_but_none_from_outside_it(): void
    {
        $codex = '.docker/drivers/codex/Dockerfile:9:';

        $this->assertSame(
            [true, false, false],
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
            [true, false, false],
            [
                ImageInstructionValidator::isPhpSettingsCopy($dockerfile.'COPY .docker/app/php/opcache.ini $PHP_INI_DIR/conf.d/journal.ini'),
                ImageInstructionValidator::isPhpSettingsCopy($dockerfile.'COPY .docker/app/php/../../agent/settings.json /etc/'),
                ImageInstructionValidator::isPhpSettingsCopy($dockerfile.'COPY resources/agents/settings.ini /etc/'),
            ],
        );
    }

    public function test_the_package_lists_an_install_reads_pass(): void
    {
        $this->assertSame(0, preg_match(ImageInstructionValidator::CONFIGURATION_COPY, 'COPY package.json package-lock.json ./'));
    }

    public function test_a_copied_settings_file_is_caught(): void
    {
        $this->assertSame(1, preg_match(
            ImageInstructionValidator::CONFIGURATION_COPY,
            'COPY resources/agents/claude-code-managed-settings.json /etc/claude-code/managed-settings.json',
        ));
    }

    /**
     * The locations the validator found under one rule.
     *
     * @return list<string>
     */
    private function faultPlacesOf(string $rule): array
    {
        $found = array_filter(
            ArchitectureTester::findingsOf(ImageInstructionValidator::class),
            fn (array $fault) => $fault['rule'] === $rule,
        );

        return array_values(array_column($found, 'location'));
    }

    public function test_a_copied_skill_is_caught(): void
    {
        $this->assertSame(1, preg_match(ImageInstructionValidator::INSTRUCTION_COPY, 'COPY resources/skills/journal/SKILL.md /opt/skills/'));
    }
}
