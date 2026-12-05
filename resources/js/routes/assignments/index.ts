import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import auto from './auto'
/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/assignments/show',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAssignmentController.php:17
* @route '/assignments/show'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
export const assign = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: assign.url(options),
    method: 'post',
})

assign.definition = {
    methods: ["post"],
    url: '/assignments/assign',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
assign.url = (options?: RouteQueryOptions) => {
    return assign.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
assign.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: assign.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
const assignForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assign.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\AssignRecordController::__invoke
* @see app/Http/Controllers/Assignments/AssignRecordController.php:21
* @route '/assignments/assign'
*/
assignForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assign.url(options),
    method: 'post',
})

assign.form = assignForm

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
export const reassign = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reassign.url(options),
    method: 'post',
})

reassign.definition = {
    methods: ["post"],
    url: '/assignments/reassign',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
reassign.url = (options?: RouteQueryOptions) => {
    return reassign.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
reassign.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reassign.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
const reassignForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reassign.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ReassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/ReassignRecordController.php:22
* @route '/assignments/reassign'
*/
reassignForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reassign.url(options),
    method: 'post',
})

reassign.form = reassignForm

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
export const unassign = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unassign.url(options),
    method: 'post',
})

unassign.definition = {
    methods: ["post"],
    url: '/assignments/unassign',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
unassign.url = (options?: RouteQueryOptions) => {
    return unassign.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
unassign.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unassign.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
const unassignForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: unassign.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\UnassignRecordController::__invoke
* @see app/Http/Controllers/Assignments/UnassignRecordController.php:22
* @route '/assignments/unassign'
*/
unassignForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: unassign.url(options),
    method: 'post',
})

unassign.form = unassignForm

const assignments = {
    show: Object.assign(show, show),
    assign: Object.assign(assign, assign),
    reassign: Object.assign(reassign, reassign),
    unassign: Object.assign(unassign, unassign),
    auto: Object.assign(auto, auto),
}

export default assignments