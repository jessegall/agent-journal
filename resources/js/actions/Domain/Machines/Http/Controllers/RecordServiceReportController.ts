import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Machines\Http\Controllers\RecordServiceReportController::__invoke
* @route '/machines/service/reports'
*/
const RecordServiceReportController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordServiceReportController.url(options),
    method: 'post',
})

RecordServiceReportController.definition = {
    methods: ["post"],
    url: '/machines/service/reports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Machines\Http\Controllers\RecordServiceReportController::__invoke
* @route '/machines/service/reports'
*/
RecordServiceReportController.url = (options?: RouteQueryOptions) => {
    return RecordServiceReportController.definition.url + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\RecordServiceReportController::__invoke
* @route '/machines/service/reports'
*/
RecordServiceReportController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordServiceReportController.url(options),
    method: 'post',
})

export default RecordServiceReportController