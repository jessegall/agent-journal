import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
const ShowScriptRunController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowScriptRunController.url(options),
    method: 'post',
})

ShowScriptRunController.definition = {
    methods: ["post"],
    url: '/scripts/runs/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
ShowScriptRunController.url = (options?: RouteQueryOptions) => {
    return ShowScriptRunController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
ShowScriptRunController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowScriptRunController.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
const ShowScriptRunControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowScriptRunController.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
ShowScriptRunControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowScriptRunController.url(options),
    method: 'post',
})

ShowScriptRunController.form = ShowScriptRunControllerForm

export default ShowScriptRunController