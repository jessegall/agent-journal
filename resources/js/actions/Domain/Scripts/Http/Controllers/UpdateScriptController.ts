import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\UpdateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/UpdateScriptController.php:33
* @route '/scripts/{script}'
*/
const UpdateScriptController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateScriptController.url(args, options),
    method: 'post',
})

UpdateScriptController.definition = {
    methods: ["post"],
    url: '/scripts/{script}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\UpdateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/UpdateScriptController.php:33
* @route '/scripts/{script}'
*/
UpdateScriptController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateScriptController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\UpdateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/UpdateScriptController.php:33
* @route '/scripts/{script}'
*/
UpdateScriptController.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateScriptController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\UpdateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/UpdateScriptController.php:33
* @route '/scripts/{script}'
*/
const UpdateScriptControllerForm = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateScriptController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\UpdateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/UpdateScriptController.php:33
* @route '/scripts/{script}'
*/
UpdateScriptControllerForm.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateScriptController.url(args, options),
    method: 'post',
})

UpdateScriptController.form = UpdateScriptControllerForm

export default UpdateScriptController