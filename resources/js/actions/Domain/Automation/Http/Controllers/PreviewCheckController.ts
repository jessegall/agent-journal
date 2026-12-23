import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\PreviewCheckController::__invoke
* @route '/automation-checks/preview'
*/
const PreviewCheckController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewCheckController.url(options),
    method: 'post',
})

PreviewCheckController.definition = {
    methods: ["post"],
    url: '/automation-checks/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\PreviewCheckController::__invoke
* @route '/automation-checks/preview'
*/
PreviewCheckController.url = (options?: RouteQueryOptions) => {
    return PreviewCheckController.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\PreviewCheckController::__invoke
* @route '/automation-checks/preview'
*/
PreviewCheckController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewCheckController.url(options),
    method: 'post',
})

export default PreviewCheckController