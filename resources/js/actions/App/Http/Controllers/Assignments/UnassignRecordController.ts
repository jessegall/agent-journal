import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
const UnassignRecordController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnassignRecordController.url(options),
    method: 'post',
})

UnassignRecordController.definition = {
    methods: ["post"],
    url: '/assignments/unassign',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
UnassignRecordController.url = (options?: RouteQueryOptions) => {
    return UnassignRecordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
UnassignRecordController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnassignRecordController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
const UnassignRecordControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UnassignRecordController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
UnassignRecordControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UnassignRecordController.url(options),
    method: 'post',
})

UnassignRecordController.form = UnassignRecordControllerForm

export default UnassignRecordController