import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
const NotificationsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotificationsIndexPage.url(options),
    method: 'get',
})

NotificationsIndexPage.definition = {
    methods: ["get","head"],
    url: '/notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
NotificationsIndexPage.url = (options?: RouteQueryOptions) => {
    return NotificationsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
NotificationsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotificationsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
NotificationsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: NotificationsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
const NotificationsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotificationsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
NotificationsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotificationsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationsIndexPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationsIndexPage.php:38
* @route '/notifications'
*/
NotificationsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotificationsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

NotificationsIndexPage.form = NotificationsIndexPageForm

export default NotificationsIndexPage