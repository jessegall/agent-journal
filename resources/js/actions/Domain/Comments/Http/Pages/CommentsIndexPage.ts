import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
const CommentsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CommentsIndexPage.url(options),
    method: 'get',
})

CommentsIndexPage.definition = {
    methods: ["get","head"],
    url: '/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
CommentsIndexPage.url = (options?: RouteQueryOptions) => {
    return CommentsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
CommentsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CommentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
CommentsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CommentsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
const CommentsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
CommentsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:38
* @route '/comments'
*/
CommentsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CommentsIndexPage.form = CommentsIndexPageForm

export default CommentsIndexPage