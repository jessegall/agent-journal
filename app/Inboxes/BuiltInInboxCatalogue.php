<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\NamedInboxResolver;

/**
 * The inboxes Core installs, ordinary inboxes bound to operational names even with no members: main, where the main
 * agent is attached and which forwards it, and one source inbox for each principal without a row.
 */
final readonly class BuiltInInboxCatalogue
{
    /**
     * The source inbox of each rowless principal, named after its actor type.
     *
     * @var array<string, string>
     */
    public const array SOURCES = ['system' => 'System'];

    public function install(): void
    {
        self::installNamed(Inbox::MAIN, 'Main inbox')->forwardToMembers();

        foreach (self::SOURCES as $name => $label) {
            self::installNamed($name, $label);
        }
    }

    /**
     * The inbox bound to the name: the one already there, or a new ordinary inbox bound to it.
     */
    private static function installNamed(string $name, string $label): Inbox
    {
        return NamedInboxResolver::withName($name)->resolve()->getOrCall(static function () use ($name, $label): Inbox {
            $inbox = Inbox::create($label);
            $inbox->bindName($name);

            return $inbox;
        });
    }
}
