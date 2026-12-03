import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
export const enable = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: enable.url(options),
    method: 'post',
})

enable.definition = {
    methods: ["post"],
    url: '/assignments/auto/enable',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
enable.url = (options?: RouteQueryOptions) => {
    return enable.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
enable.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: enable.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
const enableForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: enable.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\EnableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/EnableAutoAssignmentController.php:21
* @route '/assignments/auto/enable'
*/
enableForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: enable.url(options),
    method: 'post',
})

enable.form = enableForm

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
export const configure = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: configure.url(options),
    method: 'post',
})

configure.definition = {
    methods: ["post"],
    url: '/assignments/auto/configure',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
configure.url = (options?: RouteQueryOptions) => {
    return configure.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
configure.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: configure.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
const configureForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: configure.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\ConfigureAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ConfigureAutoAssignmentController.php:21
* @route '/assignments/auto/configure'
*/
configureForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: configure.url(options),
    method: 'post',
})

configure.form = configureForm

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
export const disable = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disable.url(options),
    method: 'post',
})

disable.definition = {
    methods: ["post"],
    url: '/assignments/auto/disable',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
disable.url = (options?: RouteQueryOptions) => {
    return disable.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
disable.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disable.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
const disableForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disable.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Assignments\DisableAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/DisableAutoAssignmentController.php:20
* @route '/assignments/auto/disable'
*/
disableForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disable.url(options),
    method: 'post',
})

disable.form = disableForm

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/assignments/auto/show',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ShowAutoAssignmentController::__invoke
* @see app/Http/Controllers/Assignments/ShowAutoAssignmentController.php:17
* @route '/assignments/auto/show'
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
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/assignments/auto/list',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\ListAutoAssignmentsController::__invoke
* @see app/Http/Controllers/Assignments/ListAutoAssignmentsController.php:19
* @route '/assignments/auto/list'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
export const candidates = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: candidates.url(options),
    method: 'get',
})

candidates.definition = {
    methods: ["get","head"],
    url: '/assignments/auto/pools',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
candidates.url = (options?: RouteQueryOptions) => {
    return candidates.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
candidates.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: candidates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
candidates.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: candidates.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
const candidatesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: candidates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
candidatesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: candidates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Assignments\AutoAssignmentCandidatesController::__invoke
* @see app/Http/Controllers/Assignments/AutoAssignmentCandidatesController.php:17
* @route '/assignments/auto/pools'
*/
candidatesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: candidates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

candidates.form = candidatesForm

const auto = {
    enable: Object.assign(enable, enable),
    configure: Object.assign(configure, configure),
    disable: Object.assign(disable, disable),
    show: Object.assign(show, show),
    list: Object.assign(list, list),
    candidates: Object.assign(candidates, candidates),
}

export default auto