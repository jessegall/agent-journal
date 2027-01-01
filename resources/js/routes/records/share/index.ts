import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\PreviewShareController::__invoke
* @route '/share/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/share/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\PreviewShareController::__invoke
* @route '/share/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\PreviewShareController::__invoke
* @route '/share/preview'
*/
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Records\IssueShareController::__invoke
* @route '/share/issue'
*/
export const issue = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issue.url(options),
    method: 'post',
})

issue.definition = {
    methods: ["post"],
    url: '/share/issue',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\IssueShareController::__invoke
* @route '/share/issue'
*/
issue.url = (options?: RouteQueryOptions) => {
    return issue.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\IssueShareController::__invoke
* @route '/share/issue'
*/
issue.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issue.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Records\ShowShareController::__invoke
* @route '/share/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/share/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\ShowShareController::__invoke
* @route '/share/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\ShowShareController::__invoke
* @route '/share/show'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Records\UpdateShareController::__invoke
* @route '/share/update'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/share/update',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\UpdateShareController::__invoke
* @route '/share/update'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\UpdateShareController::__invoke
* @route '/share/update'
*/
update.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Records\EndShareController::__invoke
* @route '/share/end'
*/
export const end = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(options),
    method: 'post',
})

end.definition = {
    methods: ["post"],
    url: '/share/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\EndShareController::__invoke
* @route '/share/end'
*/
end.url = (options?: RouteQueryOptions) => {
    return end.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\EndShareController::__invoke
* @route '/share/end'
*/
end.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(options),
    method: 'post',
})

const share = {
    preview: Object.assign(preview, preview),
    issue: Object.assign(issue, issue),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    end: Object.assign(end, end),
}

export default share