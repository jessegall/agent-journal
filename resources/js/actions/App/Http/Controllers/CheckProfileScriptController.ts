import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
const CheckProfileScriptController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckProfileScriptController.url(options),
    method: 'post',
})

CheckProfileScriptController.definition = {
    methods: ["post"],
    url: '/profiles/draft/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
CheckProfileScriptController.url = (options?: RouteQueryOptions) => {
    return CheckProfileScriptController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
CheckProfileScriptController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckProfileScriptController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
const CheckProfileScriptControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckProfileScriptController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CheckProfileScriptController::__invoke
* @see app/Http/Controllers/CheckProfileScriptController.php:18
* @route '/profiles/draft/check'
*/
CheckProfileScriptControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckProfileScriptController.url(options),
    method: 'post',
})

CheckProfileScriptController.form = CheckProfileScriptControllerForm

export default CheckProfileScriptController