<?php

declare(strict_types=1);

namespace App\Engine\SignIns;

use App\Engine\SignIns\Dto\MachineLogin;
use Illuminate\Contracts\View\Factory;
use Illuminate\Filesystem\Filesystem;

/**
 * Writes the script behind the line that takes a sign-in over on the machine it is on. It is the same for every service,
 * with the script about the program of the service in it.
 */
final readonly class MachineLoginWriter
{
    private const string VIEW = 'resources/views/sign-in-line.blade.php';

    /**
     * The functions the scripts of the services share.
     */
    private const string SHARED_SCRIPT = 'resources/sign-ins/lib/config-folder.sh';

    public function __construct(
        private Factory $views,
        private Filesystem $files,
    ) {}

    /**
     * The script that sends the sign-in with its one-time code, after a yes in the terminal.
     */
    public function write(MachineLogin $login): string
    {
        $service = ['service' => $login->serviceName];

        $data = [
            'address' => $login->address,
            'code' => $login->code,
            'number' => $login->number,
            'nameQuestion' => __('core.sign_in.line.use_account', $service),
            'keyQuestion' => __('core.sign_in.line.use_key', $service),
            'nothingFound' => $login->service->nothingFound(),
            'noTerminal' => __('core.sign_in.line.no_terminal'),
            'notTaken' => __('core.sign_in.line.not_taken', $service),
            'scripts' => [
                $this->files->get(base_path(self::SHARED_SCRIPT)),
                $this->files->get($login->service->script()),
            ],
        ];

        return $this->views->file(base_path(self::VIEW), $data)->render();
    }
}
