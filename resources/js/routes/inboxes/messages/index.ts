import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
export const store = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/inboxes/{inbox}/messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
store.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return store.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
store.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
const storeForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
storeForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const messages = {
    store: Object.assign(store, store),
}

export default messages