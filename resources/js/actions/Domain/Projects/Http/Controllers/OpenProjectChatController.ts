import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
const OpenProjectChatController = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenProjectChatController.url(args, options),
    method: 'get',
})

OpenProjectChatController.definition = {
    methods: ["get","head"],
    url: '/projects/{project}/new-chat',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
OpenProjectChatController.url = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { project: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: typeof args.project === 'object'
        ? args.project.id
        : args.project,
    }

    return OpenProjectChatController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
OpenProjectChatController.get = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenProjectChatController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
OpenProjectChatController.head = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenProjectChatController.url(args, options),
    method: 'head',
})

export default OpenProjectChatController