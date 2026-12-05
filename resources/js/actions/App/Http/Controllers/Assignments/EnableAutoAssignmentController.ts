import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
const EnableAutoAssignmentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EnableAutoAssignmentController.url(options),
    method: 'post',
})

EnableAutoAssignmentController.definition = {
    methods: ["post"],
    url: '/assignments/auto/enable',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
EnableAutoAssignmentController.url = (options?: RouteQueryOptions) => {
    return EnableAutoAssignmentController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
EnableAutoAssignmentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EnableAutoAssignmentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
const EnableAutoAssignmentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: EnableAutoAssignmentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
EnableAutoAssignmentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: EnableAutoAssignmentController.url(options),
    method: 'post',
})

EnableAutoAssignmentController.form = EnableAutoAssignmentControllerForm

export default EnableAutoAssignmentController