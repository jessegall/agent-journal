import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
const ShowAutoAssignmentController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAutoAssignmentController.url(options),
    method: 'get',
})

ShowAutoAssignmentController.definition = {
    methods: ["get","head"],
    url: '/assignments/auto/show',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
ShowAutoAssignmentController.url = (options?: RouteQueryOptions) => {
    return ShowAutoAssignmentController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
ShowAutoAssignmentController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAutoAssignmentController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
ShowAutoAssignmentController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAutoAssignmentController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
const ShowAutoAssignmentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAutoAssignmentController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
ShowAutoAssignmentControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAutoAssignmentController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:15
* @route '/assignments/auto/show'
*/
ShowAutoAssignmentControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAutoAssignmentController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAutoAssignmentController.form = ShowAutoAssignmentControllerForm

export default ShowAutoAssignmentController