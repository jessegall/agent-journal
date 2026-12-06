import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowProfileRunController::__invoke
* @see app/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
const ShowProfileRunController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowProfileRunController.url(options),
    method: 'post',
})

ShowProfileRunController.definition = {
    methods: ["post"],
    url: '/profiles/runs/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ShowProfileRunController::__invoke
* @see app/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
ShowProfileRunController.url = (options?: RouteQueryOptions) => {
    return ShowProfileRunController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowProfileRunController::__invoke
* @see app/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
ShowProfileRunController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowProfileRunController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShowProfileRunController::__invoke
* @see app/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
const ShowProfileRunControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowProfileRunController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShowProfileRunController::__invoke
* @see app/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
ShowProfileRunControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowProfileRunController.url(options),
    method: 'post',
})

ShowProfileRunController.form = ShowProfileRunControllerForm

export default ShowProfileRunController