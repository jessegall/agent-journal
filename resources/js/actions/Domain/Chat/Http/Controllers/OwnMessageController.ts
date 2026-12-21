import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\OwnMessageController::update
* @route '/chats/{inbox}/messages/{message}'
*/
export const update = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/chats/{inbox}/messages/{message}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Chat\Http\Controllers\OwnMessageController::update
* @route '/chats/{inbox}/messages/{message}'
*/
update.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            message: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        message: args.message,
    }

    return update.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OwnMessageController::update
* @route '/chats/{inbox}/messages/{message}'
*/
update.patch = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Chat\Http\Controllers\OwnMessageController::deleteMethod
* @route '/chats/{inbox}/messages/{message}/delete'
*/
export const deleteMethod = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

deleteMethod.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/messages/{message}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\OwnMessageController::deleteMethod
* @route '/chats/{inbox}/messages/{message}/delete'
*/
deleteMethod.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            message: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        message: args.message,
    }

    return deleteMethod.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OwnMessageController::deleteMethod
* @route '/chats/{inbox}/messages/{message}/delete'
*/
deleteMethod.post = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

const OwnMessageController = { update, deleteMethod, delete: deleteMethod }

export default OwnMessageController