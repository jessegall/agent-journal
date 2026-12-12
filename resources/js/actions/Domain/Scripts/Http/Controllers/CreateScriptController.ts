import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptController.php:28
* @route '/scripts'
*/
const CreateScriptController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateScriptController.url(options),
    method: 'post',
})

CreateScriptController.definition = {
    methods: ["post"],
    url: '/scripts',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptController.php:28
* @route '/scripts'
*/
CreateScriptController.url = (options?: RouteQueryOptions) => {
    return CreateScriptController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptController.php:28
* @route '/scripts'
*/
CreateScriptController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateScriptController.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptController.php:28
* @route '/scripts'
*/
const CreateScriptControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateScriptController.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptController.php:28
* @route '/scripts'
*/
CreateScriptControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateScriptController.url(options),
    method: 'post',
})

CreateScriptController.form = CreateScriptControllerForm

export default CreateScriptController