import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
const ListAutoAssignmentsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ListAutoAssignmentsController.url(options),
    method: 'get',
})

ListAutoAssignmentsController.definition = {
    methods: ["get","head"],
    url: '/assignments/auto/list',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
ListAutoAssignmentsController.url = (options?: RouteQueryOptions) => {
    return ListAutoAssignmentsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
ListAutoAssignmentsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ListAutoAssignmentsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
ListAutoAssignmentsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ListAutoAssignmentsController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
const ListAutoAssignmentsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ListAutoAssignmentsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
ListAutoAssignmentsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ListAutoAssignmentsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
ListAutoAssignmentsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ListAutoAssignmentsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ListAutoAssignmentsController.form = ListAutoAssignmentsControllerForm

export default ListAutoAssignmentsController