import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
const AutoAssignmentCandidatesController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AutoAssignmentCandidatesController.url(options),
    method: 'get',
})

AutoAssignmentCandidatesController.definition = {
    methods: ["get","head"],
    url: '/assignments/auto/pools',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
AutoAssignmentCandidatesController.url = (options?: RouteQueryOptions) => {
    return AutoAssignmentCandidatesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
AutoAssignmentCandidatesController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AutoAssignmentCandidatesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
AutoAssignmentCandidatesController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AutoAssignmentCandidatesController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
const AutoAssignmentCandidatesControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AutoAssignmentCandidatesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
AutoAssignmentCandidatesControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AutoAssignmentCandidatesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
AutoAssignmentCandidatesControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AutoAssignmentCandidatesController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AutoAssignmentCandidatesController.form = AutoAssignmentCandidatesControllerForm

export default AutoAssignmentCandidatesController