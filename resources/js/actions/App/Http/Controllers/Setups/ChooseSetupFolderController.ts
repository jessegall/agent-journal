import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
const ChooseSetupFolderController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSetupFolderController.url(args, options),
    method: 'post',
})

ChooseSetupFolderController.definition = {
    methods: ["post"],
    url: '/setups/{run}/machine-folder',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
ChooseSetupFolderController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChooseSetupFolderController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
ChooseSetupFolderController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSetupFolderController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
const ChooseSetupFolderControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseSetupFolderController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
ChooseSetupFolderControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseSetupFolderController.url(args, options),
    method: 'post',
})

ChooseSetupFolderController.form = ChooseSetupFolderControllerForm

export default ChooseSetupFolderController