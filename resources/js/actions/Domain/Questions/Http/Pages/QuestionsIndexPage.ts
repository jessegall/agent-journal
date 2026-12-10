import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
const QuestionsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: QuestionsIndexPage.url(options),
    method: 'get',
})

QuestionsIndexPage.definition = {
    methods: ["get","head"],
    url: '/questions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
QuestionsIndexPage.url = (options?: RouteQueryOptions) => {
    return QuestionsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
QuestionsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: QuestionsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
QuestionsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: QuestionsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
const QuestionsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: QuestionsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
QuestionsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: QuestionsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
QuestionsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: QuestionsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

QuestionsIndexPage.form = QuestionsIndexPageForm

export default QuestionsIndexPage