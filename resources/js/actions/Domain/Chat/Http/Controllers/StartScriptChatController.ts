import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\StartScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartScriptChatController.php:32
* @route '/scripts/{script}/chat'
*/
const StartScriptChatController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartScriptChatController.url(args, options),
    method: 'post',
})

StartScriptChatController.definition = {
    methods: ["post"],
    url: '/scripts/{script}/chat',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\StartScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartScriptChatController.php:32
* @route '/scripts/{script}/chat'
*/
StartScriptChatController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StartScriptChatController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\StartScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartScriptChatController.php:32
* @route '/scripts/{script}/chat'
*/
StartScriptChatController.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartScriptChatController.url(args, options),
    method: 'post',
})

export default StartScriptChatController