<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpSubject;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page of the help: what its address names, and the words searched for.
 */
#[Scoped]
class HelpRequest extends FormRequest
{
    /**
     * The value that holds the words somebody searches for.
     */
    private const string WORDS = 'words';

    private const string SUBJECT = 'subject';

    private const string PAGE = 'page';

    private const string TOOL = 'tool';

    /**
     * The subject the address names; not found when there is no help about it.
     */
    public function subject(): HelpSubject
    {
        return $this->library()
            ->subjectOf((string) $this->route(self::SUBJECT))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The page of the subject the address names; not found when the subject has no such page.
     */
    public function subjectPage(): HelpPage
    {
        return $this->subject()
            ->pageNamed((string) $this->route(self::PAGE))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The page of the guide the address names; not found when the guide has no such page.
     */
    public function guidePage(): HelpPage
    {
        return $this->guide()
            ->pageNamed((string) $this->route(self::PAGE))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The name of the tool the address names.
     */
    public function toolName(): string
    {
        return (string) $this->route(self::TOOL);
    }

    /**
     * The words searched for; blank for none.
     */
    public function words(): string
    {
        return $this->string(self::WORDS)->toString();
    }

    /**
     * The words take any text.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The guide for those who build extensions.
     */
    private function guide(): HelpGuide
    {
        return $this->library()->guide();
    }

    /**
     * Where the pages of the help are.
     */
    private function library(): HelpLibrary
    {
        return $this->container->make(HelpLibrary::class);
    }
}
