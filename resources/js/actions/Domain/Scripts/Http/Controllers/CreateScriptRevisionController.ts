import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptRevisionController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptRevisionController.php:37
* @route '/scripts/{script}/revisions'
*/
const CreateScriptRevisionController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateScriptRevisionController.url(args, options),
    method: 'post',
})

CreateScriptRevisionController.definition = {
    methods: ["post"],
    url: '/scripts/{script}/revisions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptRevisionController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptRevisionController.php:37
* @route '/scripts/{script}/revisions'
*/
CreateScriptRevisionController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CreateScriptRevisionController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptRevisionController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptRevisionController.php:37
* @route '/scripts/{script}/revisions'
*/
CreateScriptRevisionController.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateScriptRevisionController.url(args, options),
    method: 'post',
})

export default CreateScriptRevisionController