<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Domains\Journal;
use App\Engine\Installers\Contracts\Installer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Requests\InstallerRequest;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Response;

/**
 * Answers the one line a user runs on a machine with the script its code stands for.
 */
final readonly class ShowInstallerController
{
    private const string EXPIRED_SCRIPT = 'resources/terminal/expired-line.sh';

    public function __construct(private Journal $journal, private Filesystem $files) {}

    /**
     * The script of the installer that knows the code; for a code nobody knows, one that says so in the terminal.
     */
    public function __invoke(InstallerRequest $request): Response
    {
        $script = $this->scriptOf($request)->getOrCall($this->expiredScript(...));

        return new Response($script, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * The script of the first installer that knows the code.
     *
     * @param  InstallerRequest  $request
     * @return Option<string>
     */
    private function scriptOf(InstallerRequest $request): Option
    {
        foreach ($this->journal->extensions()->implementing(Installer::class)->make() as $installer) {
            $script = $installer->scriptFor($request->code());

            if ($script->isDefined()) {
                return $script;
            }
        }

        return new None();
    }

    /**
     * The script that only says that the line is no longer good.
     */
    private function expiredScript(): string
    {
        $script = $this->files->get(base_path(self::EXPIRED_SCRIPT));

        return strtr($script, ['@EXPIRED@' => escapeshellarg(__('core.installer.expired'))]);
    }
}
