<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Hosts\HelperContainerRunner;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Values\FilePath;
use Illuminate\Container\Attributes\Config;

/**
 * Runs one declared script of an installed module, only when it is named and only from the approved release: it is
 * refused while no isolated runner image is set up, for a module whose code is not approved, and for a script the
 * module does not declare. The script gets its input as one JSON value and nothing of the journal.
 */
final readonly class ModuleScripts
{
    public function __construct(
        private IntegrationRegistry $registry,
        private ModuleInstaller $installer,
        private Files $files,
        private HelperContainerRunner $runs,
        #[Config('journal.integrations.script_runner_image')]
        private string $runnerImage,
    ) {}

    /**
     * @param  array<string, string|int|bool>  $input
     */
    public function runOf(string $module, string $script, array $input): HostContainerRunPayload
    {
        if ($this->runnerImage === '') {
            throw IntegrationRefused::field($module, '/scripts', 'no isolated script runner is set up on this journal');
        }

        $receipt = $this->installer->index()[$module]
            ?? throw IntegrationRefused::field($module, '/scripts', 'only an installed, approved module runs scripts');

        $declaration = $this->registry->get($module)->script($script);
        $code = $this->files->read(FilePath::in(Place::Integrations, "{$receipt->release}/{$declaration->path}"));
        $environment = ['MODULE_INPUT='.json_encode($input, JSON_THROW_ON_ERROR)];

        return $this->runs->moduleScript($this->runnerImage, $code, $environment, $declaration->timeoutSeconds * 1000);
    }
}
