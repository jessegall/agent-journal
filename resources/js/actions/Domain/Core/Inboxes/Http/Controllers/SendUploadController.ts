import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Core\Inboxes\Http\Controllers\SendUploadController::__invoke
* @route '/uploads/send/{inbox}/{actor}'
*/
const SendUploadController = (args: { inbox: string | number, actor: string | number } | [inbox: string | number, actor: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendUploadController.url(args, options),
    method: 'post',
})

SendUploadController.definition = {
    methods: ["post"],
    url: '/uploads/send/{inbox}/{actor}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Core\Inboxes\Http\Controllers\SendUploadController::__invoke
* @route '/uploads/send/{inbox}/{actor}'
*/
SendUploadController.url = (args: { inbox: string | number, actor: string | number } | [inbox: string | number, actor: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            actor: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        actor: args.actor,
    }

    return SendUploadController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{actor}', parsedArgs.actor.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Core\Inboxes\Http\Controllers\SendUploadController::__invoke
* @route '/uploads/send/{inbox}/{actor}'
*/
SendUploadController.post = (args: { inbox: string | number, actor: string | number } | [inbox: string | number, actor: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendUploadController.url(args, options),
    method: 'post',
})

export default SendUploadController