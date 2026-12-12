import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @see domain/Chat/src/Http/Controllers/CloseChatTabController.php:28
* @route '/chats/{inbox}/close'
*/
const CloseChatTabController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseChatTabController.url(args, options),
    method: 'post',
})

CloseChatTabController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @see domain/Chat/src/Http/Controllers/CloseChatTabController.php:28
* @route '/chats/{inbox}/close'
*/
CloseChatTabController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CloseChatTabController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @see domain/Chat/src/Http/Controllers/CloseChatTabController.php:28
* @route '/chats/{inbox}/close'
*/
CloseChatTabController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseChatTabController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @see domain/Chat/src/Http/Controllers/CloseChatTabController.php:28
* @route '/chats/{inbox}/close'
*/
const CloseChatTabControllerForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CloseChatTabController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabController::__invoke
* @see domain/Chat/src/Http/Controllers/CloseChatTabController.php:28
* @route '/chats/{inbox}/close'
*/
CloseChatTabControllerForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CloseChatTabController.url(args, options),
    method: 'post',
})

CloseChatTabController.form = CloseChatTabControllerForm

export default CloseChatTabController