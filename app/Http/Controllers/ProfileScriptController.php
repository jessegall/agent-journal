<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\Pages\ProfileScript\ProfileScriptPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The script page of one profile, rendered from its page object.
 */
final readonly class ProfileScriptController
{
    public const string PAGE = 'scripts/Index';

    public function __construct(private ResponseFactory $inertia, private LivePageProps $live) {}

    public function __invoke(): Response
    {
        $page = ProfileScriptPage::from();

        $props = $this->live->page($page, ['script', 'editorConversation']);

        $props['tests'] = $this->live->readOn(PageData::ScriptTests, fn () => $page->tests);

        return $this->inertia->render(self::PAGE, $props)->with('title', $page->title());
    }
}
