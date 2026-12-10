<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Data\NavigationLinkData;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;

/**
 * Inertia's middleware for the journal's pages, rendered in the app view, with the side menu every page shares.
 */
final class HandleInertiaRequests extends Middleware
{
    /**
     * The side menu's pages, by their route names, in the order they show.
     */
    private const array NAVIGATION = [
        'chats.index' => 'Chats',
        'agents.index' => 'Agents',
        'inboxes.index' => 'Inboxes',
        'tasks.index' => 'Tasks',
        'plans.index' => 'Plans',
        'rules.index' => 'Rules',
        'memories.index' => 'Memories',
        'questions.index' => 'Questions',
        'documents.index' => 'Documents',
        'profiles.index' => 'Profiles',
        'skills.index' => 'Skills',
        'reminders.index' => 'Reminders',
        'comments.index' => 'Comments',
        'projects.index' => 'Projects',
        'notifications.index' => 'Notifications',
        'scripts.index' => 'Scripts',
        'settings' => 'Settings',
    ];

    protected $rootView = 'app';

    public function __construct(private readonly UrlGenerator $urls) {}

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'navigation' => $this->navigation(),
        ];
    }

    /**
     * Gives the navigation links whose routes exist.
     *
     * @return list<NavigationLinkData>
     */
    private function navigation(): array
    {
        $routes = array_filter(self::NAVIGATION, Route::has(...), ARRAY_FILTER_USE_KEY);

        return array_values(array_map($this->linkTo(...), array_keys($routes), $routes));
    }

    /**
     * Makes a navigation link to the route with its label.
     */
    private function linkTo(string $route, string $label): NavigationLinkData
    {
        return new NavigationLinkData($label, $this->urls->route($route));
    }
}
