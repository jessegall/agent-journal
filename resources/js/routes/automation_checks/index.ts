import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\PreviewCheckController::__invoke
* @route '/automation-checks/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/automation-checks/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\PreviewCheckController::__invoke
* @route '/automation-checks/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\PreviewCheckController::__invoke
* @route '/automation-checks/preview'
*/
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

const automation_checks = {
    preview: Object.assign(preview, preview),
}

export default automation_checks