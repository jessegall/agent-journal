import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
const UpdateInboxController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateInboxController.url(args, options),
    method: 'post',
})

UpdateInboxController.definition = {
    methods: ["post"],
    url: '/inboxes/{inbox}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
UpdateInboxController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateInboxController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
UpdateInboxController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateInboxController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
const UpdateInboxControllerForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateInboxController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\UpdateInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/UpdateInboxController.php:27
* @route '/inboxes/{inbox}'
*/
UpdateInboxControllerForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateInboxController.url(args, options),
    method: 'post',
})

UpdateInboxController.form = UpdateInboxControllerForm

export default UpdateInboxController