import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ReportLostMessageController::__invoke
* @route '/chats/{inbox}/lost-messages'
*/
const ReportLostMessageController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReportLostMessageController.url(args, options),
    method: 'post',
})

ReportLostMessageController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/lost-messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReportLostMessageController::__invoke
* @route '/chats/{inbox}/lost-messages'
*/
ReportLostMessageController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReportLostMessageController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReportLostMessageController::__invoke
* @route '/chats/{inbox}/lost-messages'
*/
ReportLostMessageController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReportLostMessageController.url(args, options),
    method: 'post',
})

export default ReportLostMessageController