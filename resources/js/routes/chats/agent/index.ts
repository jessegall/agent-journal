import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\UpdateChatAgentController::__invoke
* @route '/chats/{inbox}/agent'
*/
export const update = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/agent',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UpdateChatAgentController::__invoke
* @route '/chats/{inbox}/agent'
*/
update.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UpdateChatAgentController::__invoke
* @route '/chats/{inbox}/agent'
*/
update.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

const agent = {
    update: Object.assign(update, update),
}

export default agent