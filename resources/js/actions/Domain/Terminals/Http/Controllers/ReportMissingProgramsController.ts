import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ReportMissingProgramsController::__invoke
* @route '/terminal/programs-missing'
*/
const ReportMissingProgramsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReportMissingProgramsController.url(options),
    method: 'post',
})

ReportMissingProgramsController.definition = {
    methods: ["post"],
    url: '/terminal/programs-missing',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ReportMissingProgramsController::__invoke
* @route '/terminal/programs-missing'
*/
ReportMissingProgramsController.url = (options?: RouteQueryOptions) => {
    return ReportMissingProgramsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ReportMissingProgramsController::__invoke
* @route '/terminal/programs-missing'
*/
ReportMissingProgramsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReportMissingProgramsController.url(options),
    method: 'post',
})

export default ReportMissingProgramsController