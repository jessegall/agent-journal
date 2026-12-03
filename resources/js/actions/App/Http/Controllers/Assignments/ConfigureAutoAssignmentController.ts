import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
const ConfigureAutoAssignmentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfigureAutoAssignmentController.url(options),
    method: 'post',
})

ConfigureAutoAssignmentController.definition = {
    methods: ["post"],
    url: '/assignments/auto/configure',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
ConfigureAutoAssignmentController.url = (options?: RouteQueryOptions) => {
    return ConfigureAutoAssignmentController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
ConfigureAutoAssignmentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfigureAutoAssignmentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
const ConfigureAutoAssignmentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfigureAutoAssignmentController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
ConfigureAutoAssignmentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfigureAutoAssignmentController.url(options),
    method: 'post',
})

ConfigureAutoAssignmentController.form = ConfigureAutoAssignmentControllerForm

export default ConfigureAutoAssignmentController