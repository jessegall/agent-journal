import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Controllers\DeleteNotificationController::__invoke
* @route '/actions/DeleteNotificationCommand/{target}'
*/
const DeleteNotificationController = (args: { target: string | { id: string } } | [target: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteNotificationController.url(args, options),
    method: 'post',
})

DeleteNotificationController.definition = {
    methods: ["post"],
    url: '/actions/DeleteNotificationCommand/{target}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Notifications\Http\Controllers\DeleteNotificationController::__invoke
* @route '/actions/DeleteNotificationCommand/{target}'
*/
DeleteNotificationController.url = (args: { target: string | { id: string } } | [target: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { target: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { target: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            target: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        target: typeof args.target === 'object'
        ? args.target.id
        : args.target,
    }

    return DeleteNotificationController.definition.url
            .replace('{target}', parsedArgs.target.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Controllers\DeleteNotificationController::__invoke
* @route '/actions/DeleteNotificationCommand/{target}'
*/
DeleteNotificationController.post = (args: { target: string | { id: string } } | [target: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteNotificationController.url(args, options),
    method: 'post',
})

export default DeleteNotificationController