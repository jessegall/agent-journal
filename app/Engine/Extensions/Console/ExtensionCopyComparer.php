<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Trial\CopyReader;
use App\Engine\Extensions\Trial\CopySnapshot;
use App\Engine\Extensions\Trial\ShapeChange;
use App\Engine\Extensions\Trial\SilentQueues;
use Illuminate\Console\Command;
use Override;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;

/**
 * Compares a copy of the database with its snapshot from before an extension migrated it, and lists what came into
 * being and which of its own tables are gone. It refuses what changes anything that is not of the extension.
 * It runs in the image without the extension.
 */
final class ExtensionCopyComparer extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:compare-extension-copy {package}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_copy_comparer.description'));
    }

    /**
     * Reads the snapshot from its input and prints a line for each new migration, table and sequence, or one for each
     * change that is refused.
     */
    public function handle(SilentQueues $queues, CopyReader $copy): int
    {
        $queues->silence();

        foreach (ExtensionName::of((string) $this->argument('package')) as $name) {
            return $this->compare(CopySnapshot::decode($this->read($this->input)), $copy->snapshot(), $name->key);
        }

        return self::FAILURE;
    }

    /**
     * Prints why the change between the two copies is refused; fails when anything is.
     */
    private function compare(CopySnapshot $before, CopySnapshot $after, string $key): int
    {
        $change = new ShapeChange($before->objects, $after->objects, $key);
        $refusals = $change->refusals();

        foreach ($refusals as $refusal) {
            $this->line(__('core.engine.extensions.console.copy_comparer.compare.line', ['refusal' => $refusal]));
        }

        if ($refusals !== []) {
            return self::FAILURE;
        }

        $new = [
            'migration' => array_values(array_diff($after->migrations, $before->migrations)),
            'table' => $change->tables(),
            'sequence' => $change->sequences(),
            'gone' => $change->gone(),
        ];

        foreach ($new as $type => $names) {
            foreach ($names as $name) {
                $this->line("{$type}\t{$name}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * Everything the command was given on its input.
     */
    private function read(InputInterface $input): string
    {
        $stream = $input instanceof StreamableInputInterface ? $input->getStream() : null;

        return (string) stream_get_contents($stream ?? STDIN);
    }
}
