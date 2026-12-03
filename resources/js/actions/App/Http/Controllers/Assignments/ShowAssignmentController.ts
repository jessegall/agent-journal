import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
const ShowAssignmentController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAssignmentController.url(options),
    method: 'get',
})

ShowAssignmentController.definition = {
    methods: ["get","head"],
    url: '/assignments/show',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
ShowAssignmentController.url = (options?: RouteQueryOptions) => {
    return ShowAssignmentController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
ShowAssignmentController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAssignmentController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
ShowAssignmentController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAssignmentController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
const ShowAssignmentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAssignmentController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
ShowAssignmentControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAssignmentController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
ShowAssignmentControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowAssignmentController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowAssignmentController.form = ShowAssignmentControllerForm

export default ShowAssignmentController