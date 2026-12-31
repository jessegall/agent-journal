import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingStartController::__invoke
* @route '/terminal/starts/{chat}'
*/
export const take = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: take.url(args, options),
    method: 'post',
})

take.definition = {
    methods: ["post"],
    url: '/terminal/starts/{chat}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingStartController::__invoke
* @route '/terminal/starts/{chat}'
*/
take.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return take.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingStartController::__invoke
* @route '/terminal/starts/{chat}'
*/
take.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: take.url(args, options),
    method: 'post',
})

const starts = {
    take: Object.assign(take, take),
}

export default starts