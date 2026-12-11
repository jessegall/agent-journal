import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
const DeleteInboxController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteInboxController.url(args, options),
    method: 'post',
})

DeleteInboxController.definition = {
    methods: ["post"],
    url: '/inboxes/{inbox}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
DeleteInboxController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DeleteInboxController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
DeleteInboxController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteInboxController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
const DeleteInboxControllerForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteInboxController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\DeleteInboxController::__invoke
* @see domain/Inboxes/src/Http/Controllers/DeleteInboxController.php:27
* @route '/inboxes/{inbox}/remove'
*/
DeleteInboxControllerForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteInboxController.url(args, options),
    method: 'post',
})

DeleteInboxController.form = DeleteInboxControllerForm

export default DeleteInboxController