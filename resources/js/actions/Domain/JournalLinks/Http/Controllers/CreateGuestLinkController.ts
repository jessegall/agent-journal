import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\CreateGuestLinkController::__invoke
* @route '/chats/{inbox}/guest-links'
*/
const CreateGuestLinkController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateGuestLinkController.url(args, options),
    method: 'post',
})

CreateGuestLinkController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/guest-links',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\CreateGuestLinkController::__invoke
* @route '/chats/{inbox}/guest-links'
*/
CreateGuestLinkController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CreateGuestLinkController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\CreateGuestLinkController::__invoke
* @route '/chats/{inbox}/guest-links'
*/
CreateGuestLinkController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateGuestLinkController.url(args, options),
    method: 'post',
})

export default CreateGuestLinkController