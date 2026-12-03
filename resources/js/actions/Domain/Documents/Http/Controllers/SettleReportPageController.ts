import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
const SettleReportPageController = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SettleReportPageController.url(args, options),
    method: 'post',
})

SettleReportPageController.definition = {
    methods: ["post"],
    url: '/documents/reports/{report}/settle',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
SettleReportPageController.url = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { report: args }
    }

    if (Array.isArray(args)) {
        args = {
            report: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        report: args.report,
    }

    return SettleReportPageController.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
SettleReportPageController.post = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SettleReportPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
const SettleReportPageControllerForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SettleReportPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
SettleReportPageControllerForm.post = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SettleReportPageController.url(args, options),
    method: 'post',
})

SettleReportPageController.form = SettleReportPageControllerForm

export default SettleReportPageController