import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellLineReportController::__invoke
* @route '/shell-segments/line'
*/
const ShellLineReportController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellLineReportController.url(options),
    method: 'post',
})

ShellLineReportController.definition = {
    methods: ["post"],
    url: '/shell-segments/line',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellLineReportController::__invoke
* @route '/shell-segments/line'
*/
ShellLineReportController.url = (options?: RouteQueryOptions) => {
    return ShellLineReportController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellLineReportController::__invoke
* @route '/shell-segments/line'
*/
ShellLineReportController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellLineReportController.url(options),
    method: 'post',
})

export default ShellLineReportController