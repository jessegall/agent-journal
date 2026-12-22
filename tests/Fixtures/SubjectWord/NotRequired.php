<?php

declare(strict_types=1);

namespace Tests\Fixtures\SubjectWord\NotRequired\Domain\Agents
{
    use App\Engine\Domains\DependencyDeclaration;

    final class AgentsDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration();
        }
    }

    final class UserChatReader
    {
        public function chatOf(): string
        {
            return '';
        }

        /**
         * @return list<string>
         */
        public function readAll(): array
        {
            $chats = [];

            return $chats;
        }
    }
}

namespace Tests\Fixtures\SubjectWord\NotRequired\Domain\Chat
{
    use App\Engine\Domains\DependencyDeclaration;

    final class ChatDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration();
        }
    }
}
