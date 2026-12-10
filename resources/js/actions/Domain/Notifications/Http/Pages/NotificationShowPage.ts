import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
const NotificationShowPage = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotificationShowPage.url(args, options),
    method: 'get',
})

NotificationShowPage.definition = {
    methods: ["get","head"],
    url: '/notifications/{notification}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
NotificationShowPage.url = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: args.notification,
    }

    return NotificationShowPage.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
NotificationShowPage.get = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotificationShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
NotificationShowPage.head = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: NotificationShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
const NotificationShowPageForm = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotificationShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
NotificationShowPageForm.get = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotificationShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Notifications\Http\Pages\NotificationShowPage::__invoke
* @see domain/Notifications/src/Http/Pages/NotificationShowPage.php:38
* @route '/notifications/{notification}'
*/
NotificationShowPageForm.head = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotificationShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

NotificationShowPage.form = NotificationShowPageForm

export default NotificationShowPage