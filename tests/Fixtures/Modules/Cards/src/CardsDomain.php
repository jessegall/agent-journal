<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\CommandScope;
use App\Bus\Contracts\CommandMiddlewareProvider;
use App\Bus\Contracts\CommandProvider;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Modules\Cards\CommandMiddleware\RecordCards;
use Tests\Fixtures\Modules\Cards\Commands\DealCards\DealCardsCommand;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\QueueCard\QueueCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\ReturnCard\ReturnCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\ShuffleDeck\ShuffleDeckCommand;
use Tests\Fixtures\Modules\Cards\Commands\TerminalCard\TerminalCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\YieldCard\YieldCardCommand;
use Tests\Fixtures\Modules\Cards\Policies\DeckPolicy;

/**
 * A second test module standing in for another owner of commands: one exported, one private.
 */
final class CardsDomain extends Domain implements CommandMiddlewareProvider, CommandProvider, PolicyProvider
{
    public function description(): string
    {
        return 'Cards drawn and shuffled: a second module outside the domain folder for the command bus tests.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->commands(DrawCardCommand::class)
            ->build();
    }

    public function commands(): array
    {
        return [
            DrawCardCommand::class,
            ShuffleDeckCommand::class,
            ReturnCardCommand::class,
            YieldCardCommand::class,
            TerminalCardCommand::class,
            QueueCardCommand::class,
            DealCardsCommand::class,
        ];
    }

    public function commandMiddleware(): array
    {
        return [MiddlewareDeclaration::around(RecordCards::class, CommandScope::all())];
    }

    public function policies(): array
    {
        return [new PolicyDefinition(DeckPolicy::class, [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete])];
    }
}
