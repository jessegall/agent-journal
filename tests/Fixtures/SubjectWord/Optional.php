<?php

declare(strict_types=1);

namespace Tests\Fixtures\SubjectWord\Optional\Domain\Chat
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

namespace Tests\Fixtures\SubjectWord\Optional\Domain\Plans
{
    use App\Engine\Domains\Attributes\RequiresOptionalDomain;
    use App\Engine\Domains\DependencyDeclaration;
    use Tests\Fixtures\SubjectWord\Optional\Domain\Chat\ChatDomain;

    final class PlansDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration(optional: [ChatDomain::class]);
        }
    }

    #[RequiresOptionalDomain(ChatDomain::class)]
    final class PlanChatCard
    {
        public function chatOf(string $chatId): string
        {
            return $chatId;
        }
    }

    final class PlanNotice
    {
        public string $chatId = '';
    }
}
