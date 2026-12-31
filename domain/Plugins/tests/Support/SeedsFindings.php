<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Some;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
use Illuminate\Filesystem\Filesystem;

/**
 * A plugin that describes its rules, switched on for a project, and a check of it with a few findings.
 */
trait SeedsFindings
{
    /**
     * The file most of the findings are in, as the check read it.
     */
    private const string CODE = <<<'PHP'
        <?php

        final class Order
        {
            /** The lines of the order. */
            public function lines(): array
            {
                return $this->isPaid ? [] : $this->rows;
            }

            /** The state a new order starts in. */
            public const string FIRST = 'open';
        }
        PHP;

    /**
     * The plugin switched on for a project with a folder.
     */
    protected function choiceWithRules(): ProjectPluginResource
    {
        $folder = "{$this->importsRoot}/imports/1.0.0/rules";
        $disk = new Filesystem();

        $disk->ensureDirectoryExists($folder);

        $disk->put("{$folder}/rules.json", (string) json_encode([
            'skills' => ['example-words' => 'Words'],
            'rules' => ['inline-note' => [
                'name' => 'Inline note',
                'meaning' => 'The note stands on one line.',
                'repair' => 'Give it lines of its own.',
                'skill' => 'example-words',
                'wrong' => '/** Note. */',
                'right' => '/* Note. */',
            ]],
        ]));

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run'], [
            ...self::CHECKS,
            'files' => ['skills/imported.md', 'rules/rules.json'],
            'checker' => [
                'key' => 'line-counter',
                'files' => ['**'],
                'rules' => 'rules/rules.json',
            ],
        ]);

        return $this->switchedOnFor($this->projectWithCheckout(), $release);
    }

    /**
     * A check with three findings of the described rule in two files, and one of another rule.
     */
    protected function runWithFindings(ProjectPluginResource $choice): PluginCheckRun
    {
        return $this->checkRunOf($choice, [
            'state' => 'findings',
            'snapshot_folder' => 'kept',
            'findings_count' => 4,
        ], [
            [
                'path' => 'src/Order.php',
                'line' => 11,
                'rule' => 'inline-note',
                'text' => '/** The state. */',
            ],
            [
                'path' => 'src/Order.php',
                'line' => 5,
                'rule' => 'inline-note',
                'text' => '/** The lines. */',
            ],
            [
                'path' => 'src/Order.php',
                'line' => 8,
                'rule' => 'short-if',
                'text' => 'return $this->isPaid',
            ],
            [
                'path' => 'src/Basket.php',
                'line' => 2,
                'rule' => 'inline-note',
                'text' => '/** A basket. */',
            ],
        ]);
    }

    /**
     * Has the container that reads a file of a snapshot print this and end with the code.
     */
    protected function containerReads(string $printed, int $exitCode = 0): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturn(new ContainerResult(new Some($exitCode), $printed));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
