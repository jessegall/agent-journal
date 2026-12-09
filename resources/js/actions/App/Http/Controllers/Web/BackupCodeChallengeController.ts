import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
const BackupCodeChallengeController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: BackupCodeChallengeController.url(options),
    method: 'get',
})

BackupCodeChallengeController.definition = {
    methods: ["get","head"],
    url: '/two-factor-challenge/backup-code',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
BackupCodeChallengeController.url = (options?: RouteQueryOptions) => {
    return BackupCodeChallengeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
BackupCodeChallengeController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: BackupCodeChallengeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
BackupCodeChallengeController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: BackupCodeChallengeController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
const BackupCodeChallengeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: BackupCodeChallengeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
BackupCodeChallengeControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: BackupCodeChallengeController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\BackupCodeChallengeController::__invoke
* @see app/Http/Controllers/Web/BackupCodeChallengeController.php:20
* @route '/two-factor-challenge/backup-code'
*/
BackupCodeChallengeControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: BackupCodeChallengeController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

BackupCodeChallengeController.form = BackupCodeChallengeControllerForm

export default BackupCodeChallengeController