import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationController::__invoke
* @route '/actions/UpdateNotificationCommand/{target}'
*/
const UpdateNotificationController = (args: { target: string | { id: string } } | [target: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateNotificationController.url(args, options),
    method: 'post',
})

UpdateNotificationController.definition = {
    methods: ["post"],
    url: '/actions/UpdateNotificationCommand/{target}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationController::__invoke
* @route '/actions/UpdateNotificationCommand/{target}'
*/
UpdateNotificationController.url = (args: { target: string | { id: string } } | [target: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return UpdateNotificationController.definition.url
            .replace('{target}', parsedArgs.target.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationController::__invoke
* @route '/actions/UpdateNotificationCommand/{target}'
*/
UpdateNotificationController.post = (args: { target: string | { id: string } } | [target: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateNotificationController.url(args, options),
    method: 'post',
})

export default UpdateNotificationController