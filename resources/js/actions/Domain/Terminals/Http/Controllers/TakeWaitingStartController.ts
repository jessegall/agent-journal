import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingStartController::__invoke
* @route '/terminal/starts/{chat}'
*/
const TakeWaitingStartController = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeWaitingStartController.url(args, options),
    method: 'post',
})

TakeWaitingStartController.definition = {
    methods: ["post"],
    url: '/terminal/starts/{chat}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingStartController::__invoke
* @route '/terminal/starts/{chat}'
*/
TakeWaitingStartController.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { chat: args }
    }

    if (Array.isArray(args)) {
        args = {
            chat: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        chat: args.chat,
    }

    return TakeWaitingStartController.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingStartController::__invoke
* @route '/terminal/starts/{chat}'
*/
TakeWaitingStartController.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeWaitingStartController.url(args, options),
    method: 'post',
})

export default TakeWaitingStartController