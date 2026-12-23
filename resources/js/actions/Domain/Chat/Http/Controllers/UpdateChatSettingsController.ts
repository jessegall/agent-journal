import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\UpdateChatSettingsController::__invoke
* @route '/chats/{inbox}/settings'
*/
const UpdateChatSettingsController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateChatSettingsController.url(args, options),
    method: 'post',
})

UpdateChatSettingsController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UpdateChatSettingsController::__invoke
* @route '/chats/{inbox}/settings'
*/
UpdateChatSettingsController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateChatSettingsController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UpdateChatSettingsController::__invoke
* @route '/chats/{inbox}/settings'
*/
UpdateChatSettingsController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateChatSettingsController.url(args, options),
    method: 'post',
})

export default UpdateChatSettingsController