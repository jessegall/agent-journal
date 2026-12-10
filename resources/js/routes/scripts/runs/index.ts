import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/scripts/runs/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\ShowScriptRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/ShowScriptRunController.php:16
* @route '/scripts/runs/show'
*/
showForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

show.form = showForm

const runs = {
    show: Object.assign(show, show),
}

export default runs