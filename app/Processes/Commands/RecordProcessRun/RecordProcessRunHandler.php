<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordProcessRun;

use App\Access\Contracts\ShellAdmission;
use App\Access\Dtos\Admission;
use App\Bus\Contracts\CommandHandler;

final readonly class RecordProcessRunHandler implements CommandHandler
{
    public function __construct(private ShellAdmission $admissions) {}

    public function handle(RecordProcessRunCommand $command): Admission
    {
        $context = $command->context;

        return $this->admissions->admit($command->line, $context->dialect, $context, $command->requestKey);
    }
}
