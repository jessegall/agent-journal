<?php

declare(strict_types=1);

namespace Tests\Fixtures\SubjectWord\Required\Domain\Agents
{
    use App\Engine\Domains\DependencyDeclaration;

    final class AgentsDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration();
        }
    }
}

namespace Tests\Fixtures\SubjectWord\Required\Domain\Chat
{
    use App\Engine\Domains\DependencyDeclaration;
    use Tests\Fixtures\SubjectWord\Required\Domain\Agents\AgentsDomain;

    final class ChatDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration(required: [AgentsDomain::class]);
        }
    }

    final class ChatAgentReader
    {
        public function agentOf(string $agentId): string
        {
            return $agentId;
        }
    }
}

namespace Tests\Fixtures\SubjectWord\Required\Domain\Tasks
{
    use App\Engine\Domains\DependencyDeclaration;
    use Tests\Fixtures\SubjectWord\Required\Domain\Chat\ChatDomain;

    final class TasksDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration(required: [ChatDomain::class]);
        }
    }

    final class TaskNotice
    {
        public string $chatId = '';

        public function agentName(): string
        {
            return '';
        }
    }
}
