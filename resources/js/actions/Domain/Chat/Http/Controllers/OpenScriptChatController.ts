import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\OpenScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/OpenScriptChatController.php:25
* @route '/scripts/{script}/chat'
*/
const OpenScriptChatController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenScriptChatController.url(args, options),
    method: 'get',
})

OpenScriptChatController.definition = {
    methods: ["get","head"],
    url: '/scripts/{script}/chat',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\OpenScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/OpenScriptChatController.php:25
* @route '/scripts/{script}/chat'
*/
OpenScriptChatController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { script: args }
    }

    if (Array.isArray(args)) {
        args = {
            script: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
    }

    return OpenScriptChatController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OpenScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/OpenScriptChatController.php:25
* @route '/scripts/{script}/chat'
*/
OpenScriptChatController.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenScriptChatController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\OpenScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/OpenScriptChatController.php:25
* @route '/scripts/{script}/chat'
*/
OpenScriptChatController.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenScriptChatController.url(args, options),
    method: 'head',
})

export default OpenScriptChatController