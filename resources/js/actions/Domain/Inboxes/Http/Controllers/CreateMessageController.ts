import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
const CreateMessageController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateMessageController.url(args, options),
    method: 'post',
})

CreateMessageController.definition = {
    methods: ["post"],
    url: '/inboxes/{inbox}/messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
CreateMessageController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CreateMessageController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
CreateMessageController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateMessageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
const CreateMessageControllerForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateMessageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Inboxes\Http\Controllers\CreateMessageController::__invoke
* @see domain/Inboxes/src/Http/Controllers/CreateMessageController.php:27
* @route '/inboxes/{inbox}/messages'
*/
CreateMessageControllerForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateMessageController.url(args, options),
    method: 'post',
})

CreateMessageController.form = CreateMessageControllerForm

export default CreateMessageController