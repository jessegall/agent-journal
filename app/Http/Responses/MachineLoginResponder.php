<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\SignIns\Dto\MachineLogin;
use App\Engine\SignIns\MachineLogins;
use Illuminate\Http\Response;

/**
 * Answers the terminal of someone who takes a sign-in over from their machine.
 */
final readonly class MachineLoginResponder
{
    private const string PLAIN_TEXT = 'text/plain';

    public function __construct(private MachineLogins $logins) {}

    /**
     * The script that asks first and then sends the sign-in, which nothing on the way may keep.
     */
    public function script(MachineLogin $login): Response
    {
        return new Response($this->logins->scriptFor($login), Response::HTTP_OK, [
            'Content-Type' => self::PLAIN_TEXT,
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * The line the script prints once the sign-in is taken.
     */
    public function taken(): Response
    {
        return new Response(__('core.sign_in.line.taken'), Response::HTTP_OK, ['Content-Type' => self::PLAIN_TEXT]);
    }
}
