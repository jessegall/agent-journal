import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see app/Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
const ConfirmSetupFolderController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmSetupFolderController.url(args, options),
    method: 'post',
})

ConfirmSetupFolderController.definition = {
    methods: ["post"],
    url: '/setups/{run}/folder',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see app/Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
ConfirmSetupFolderController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return ConfirmSetupFolderController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see app/Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
ConfirmSetupFolderController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmSetupFolderController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see app/Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
const ConfirmSetupFolderControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmSetupFolderController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see app/Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
ConfirmSetupFolderControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmSetupFolderController.url(args, options),
    method: 'post',
})

ConfirmSetupFolderController.form = ConfirmSetupFolderControllerForm

export default ConfirmSetupFolderController