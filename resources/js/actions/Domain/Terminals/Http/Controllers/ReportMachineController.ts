import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ReportMachineController::__invoke
* @route '/machines/next'
*/
const ReportMachineController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReportMachineController.url(options),
    method: 'post',
})

ReportMachineController.definition = {
    methods: ["post"],
    url: '/machines/next',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ReportMachineController::__invoke
* @route '/machines/next'
*/
ReportMachineController.url = (options?: RouteQueryOptions) => {
    return ReportMachineController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ReportMachineController::__invoke
* @route '/machines/next'
*/
ReportMachineController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReportMachineController.url(options),
    method: 'post',
})

export default ReportMachineController