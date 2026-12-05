import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
const DisableAutoAssignmentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DisableAutoAssignmentController.url(options),
    method: 'post',
})

DisableAutoAssignmentController.definition = {
    methods: ["post"],
    url: '/assignments/auto/disable',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
DisableAutoAssignmentController.url = (options?: RouteQueryOptions) => {
    return DisableAutoAssignmentController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
DisableAutoAssignmentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DisableAutoAssignmentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
const DisableAutoAssignmentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DisableAutoAssignmentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
DisableAutoAssignmentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DisableAutoAssignmentController.url(options),
    method: 'post',
})

DisableAutoAssignmentController.form = DisableAutoAssignmentControllerForm

export default DisableAutoAssignmentController