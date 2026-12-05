import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
const AssignRecordController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AssignRecordController.url(options),
    method: 'post',
})

AssignRecordController.definition = {
    methods: ["post"],
    url: '/assignments/assign',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
AssignRecordController.url = (options?: RouteQueryOptions) => {
    return AssignRecordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
AssignRecordController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AssignRecordController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
const AssignRecordControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AssignRecordController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
AssignRecordControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AssignRecordController.url(options),
    method: 'post',
})

AssignRecordController.form = AssignRecordControllerForm

export default AssignRecordController