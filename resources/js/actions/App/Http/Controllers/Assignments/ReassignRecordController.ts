import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
const ReassignRecordController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassignRecordController.url(options),
    method: 'post',
})

ReassignRecordController.definition = {
    methods: ["post"],
    url: '/assignments/reassign',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
ReassignRecordController.url = (options?: RouteQueryOptions) => {
    return ReassignRecordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
ReassignRecordController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassignRecordController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
const ReassignRecordControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassignRecordController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
ReassignRecordControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassignRecordController.url(options),
    method: 'post',
})

ReassignRecordController.form = ReassignRecordControllerForm

export default ReassignRecordController