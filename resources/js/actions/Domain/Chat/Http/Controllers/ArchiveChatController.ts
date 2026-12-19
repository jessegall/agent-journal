import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ArchiveChatController::__invoke
* @route '/chats/{inbox}/archive'
*/
const ArchiveChatController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ArchiveChatController.url(args, options),
    method: 'post',
})

ArchiveChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/archive',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ArchiveChatController::__invoke
* @route '/chats/{inbox}/archive'
*/
ArchiveChatController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ArchiveChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ArchiveChatController::__invoke
* @route '/chats/{inbox}/archive'
*/
ArchiveChatController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ArchiveChatController.url(args, options),
    method: 'post',
})

export default ArchiveChatController