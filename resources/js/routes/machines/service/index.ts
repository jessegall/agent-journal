import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
export const state = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: state.url(options),
    method: 'get',
})

state.definition = {
    methods: ["get","head"],
    url: '/machines/service/state',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
state.url = (options?: RouteQueryOptions) => {
    return state.definition.url + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
state.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: state.url(options),
    method: 'get',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
state.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: state.url(options),
    method: 'head',
})

/**
* @see \Domain\Machines\Http\Controllers\RecordServiceReportController::__invoke
* @route '/machines/service/reports'
*/
export const reports = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reports.url(options),
    method: 'post',
})

reports.definition = {
    methods: ["post"],
    url: '/machines/service/reports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Machines\Http\Controllers\RecordServiceReportController::__invoke
* @route '/machines/service/reports'
*/
reports.url = (options?: RouteQueryOptions) => {
    return reports.definition.url + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\RecordServiceReportController::__invoke
* @route '/machines/service/reports'
*/
reports.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reports.url(options),
    method: 'post',
})

const service = {
    state: Object.assign(state, state),
    reports: Object.assign(reports, reports),
}

export default service