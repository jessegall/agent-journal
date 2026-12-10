import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
const QuestionShowPage = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: QuestionShowPage.url(args, options),
    method: 'get',
})

QuestionShowPage.definition = {
    methods: ["get","head"],
    url: '/questions/{question}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
QuestionShowPage.url = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { question: args }
    }

    if (Array.isArray(args)) {
        args = {
            question: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        question: args.question,
    }

    return QuestionShowPage.definition.url
            .replace('{question}', parsedArgs.question.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
QuestionShowPage.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: QuestionShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
QuestionShowPage.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: QuestionShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
const QuestionShowPageForm = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: QuestionShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
QuestionShowPageForm.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: QuestionShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:38
* @route '/questions/{question}'
*/
QuestionShowPageForm.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: QuestionShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

QuestionShowPage.form = QuestionShowPageForm

export default QuestionShowPage