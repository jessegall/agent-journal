import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\IssueShareController::__invoke
* @route '/share/issue'
*/
const IssueShareController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueShareController.url(options),
    method: 'post',
})

IssueShareController.definition = {
    methods: ["post"],
    url: '/share/issue',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\IssueShareController::__invoke
* @route '/share/issue'
*/
IssueShareController.url = (options?: RouteQueryOptions) => {
    return IssueShareController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\IssueShareController::__invoke
* @route '/share/issue'
*/
IssueShareController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueShareController.url(options),
    method: 'post',
})

export default IssueShareController