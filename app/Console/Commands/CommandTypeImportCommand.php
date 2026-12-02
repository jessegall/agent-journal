<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Api\Processes\ImportProposalsPayload;
use App\Bus\Attributes\Console\JournalRoute;
use App\Console\Concerns\RunsApiPipelines;
use App\Shell\Enums\JournalRouteType;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Exceptions\FileMissing;
use Illuminate\Console\Command;

/**
 * Imports a repository declaration file as proposals: the file is read here, on the agent's side, and sent whole.
 */
#[JournalRoute(JournalRouteType::Write)]
final class CommandTypeImportCommand extends Command
{
    use RunsApiPipelines;

    protected $signature = 'command-type:import {file : The declaration file} {--request-key= : The key that makes a retry get the same answer} {--json}';

    protected $description = 'Import a declaration file as proposals';

    public function handle(Files $files): int
    {
        $file = (string) $this->argument('file');

        try {
            $declarations = $files->readNamed($file);
        } catch (FileMissing) {
            $this->error("There is no declaration file at {$file}.");

            return self::FAILURE;
        }

        return $this->runCall(ImportProposalsPayload::from([
            'declarations' => $declarations,
            'requestKey' => $this->requestKey(),
        ]));
    }
}
