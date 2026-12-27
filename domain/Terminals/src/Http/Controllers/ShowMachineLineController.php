<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Files\MachineWindowFile;
use Domain\Terminals\Files\MachineWorkerFile;
use Domain\Terminals\Http\Requests\ShowMachineLineRequest;
use Domain\Terminals\Models\Machine;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;

/**
 * Delivers the connect script only while the line can still be used.
 */
final readonly class ShowMachineLineController
{
    public function __construct(
        private Filesystem $files,
        private MachineWorkerFile $worker,
        private MachineWindowFile $windowFiles,
    ) {}

    /**
     * Sends the script with the words the user reads in the terminal.
     */
    public function __invoke(ShowMachineLineRequest $request): Response
    {
        $code = $request->code();

        if (! Machine::query()->withOpenCode($code)->exists()) {
            throw new GoneHttpException(__('terminals.machines.line_expired'));
        }

        $path = base_path('domain/Terminals/resources/terminal/connect.sh');
        $script = $this->files->get($path);
        $window = $this->files->get(base_path('domain/Terminals/resources/terminal/connect-window.sh'));
        $window = strtr($window, ['@STOP@' => escapeshellarg(__('terminals.machines.window_stop'))]);
        $windowFiles = json_encode($this->windowFiles->contents(), JSON_THROW_ON_ERROR);
        $command = $this->files->get(base_path('domain/Terminals/resources/terminal/connect-command.sh'));

        $words = [
            '@TITLE@' => escapeshellarg(__('terminals.machines.connect_title')),
            '@NAME@' => escapeshellarg(__('terminals.machines.enter_name')),
            '@CONSENT@' => escapeshellarg(__('terminals.machines.consent')),
            '@QUESTION@' => escapeshellarg(__('terminals.machines.confirm_connect')),
            '@CONNECTED@' => escapeshellarg(__('terminals.machines.connected')),
            '@EXISTS@' => escapeshellarg(__('terminals.machines.already_connected')),
            '@REQUIRED@' => escapeshellarg(__('terminals.machines.required_tools')),
            '@WORKER@' => escapeshellarg($this->worker->contents()),
            '@WINDOW@' => escapeshellarg($window),
            '@WINDOW_FILES@' => escapeshellarg($windowFiles),
            '@COMMAND@' => escapeshellarg($command),
            '@COMMAND_PATH@' => escapeshellarg(__('terminals.machines.command_path')),
        ];

        $line = strtr($script, $words);

        return new Response($line, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
