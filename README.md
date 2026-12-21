# Drupal Lenient Composer Plugin

Lenient with it, Drupal 12 with it.

## Why?

When a new major version of Drupal is released, contrib modules and themes need updates too. Their `drupal/core`
constraint stops Composer from installing them on the new version, which blocks the work to make them compatible.

For Drupal 9, the Drupal community introduced a lenient Composer facade that modified the `drupal/core` constraint for
packages. We hit the same problem with Drupal 10, and at DrupalCon Portland 2022 decided a Composer plugin is the best
approach.

See [Add a composer plugin that supports 'composer require-lenient' to support major version transitions](https://www.drupal.org/project/drupal/issues/3267143).

Drupal documentation page: [Using Drupal's Lenient Composer Endpoint](https://www.drupal.org/docs/develop/using-composer/using-drupals-lenient-composer-endpoint).

## Before
Imagine that you are using drupal/token and it is not yet compatible with Drupal 10. You try to upgrade to Drupal 10 via Composer!

```
composer require drupal/core-recommended:^10 drupal/core-composer-scaffold:^10 --with-all-dependencies
```
![image](https://github.com/mglaman/composer-drupal-lenient/assets/539205/a4950149-a7ae-4d03-a786-716ebaa7dee0)

Yikes! You are blocked. You don't want to go and fix the drupal/token module itself. How do you move forward?
 
## After

This thing to the rescue! Run a few commands to add this tool to your composer.json file, and then try again.

```
composer config repositories.lenient composer https://packages.drupal.org/lenient 
composer config --merge --json extra.drupal-lenient.allowed-list '["drupal/token"]'
composer require drupal/core-recommended:^10 drupal/core-composer-scaffold:^10 --with-all-dependencies
```

Voila! It's basically cheating and letting Composer "I know it's not technically compatible with Drupal 10, just download it anyway"
There's one more step. You'll need to [patch the info.yml](https://docs.cweagans.net/composer-patches/usage/defining-patches/) file on the contributed module, drupal/token in this case, to ensure that the
module can remain installed to the Drupal database. It is *very* likely that this patch already exists in the module's issue queue. 

## How

This subscribes to `PluginEvents::PRE_POOL_CREATE` and filters packages. This is inspired by `symfony/flex`, but it does
not filter out packages. It rewrites the `drupal/core` constraint on any package with a type of `drupal-*`,
excluding `drupal-core`. The constraint is set to `'^8 || ^9 || ^10 || ^11 || ^12'` for `drupal/core`.

## Try it

Set up a fresh Drupal 12 site with this plugin. The `composer config` command allows the plugin up front, so
`composer require` doesn't stop to ask.

```shell
composer create-project drupal/recommended-project d12
cd d12
composer config --no-plugins allow-plugins.mglaman/composer-drupal-lenient true
composer require mglaman/composer-drupal-lenient
```

The plugin only works against specified packages. To allow a package to have a lenient Drupal core version constraint,
you must add it to `extra.drupal-lenient.allowed-list`. The following is an example to add Simplenews via the command line 
with `composer config`

```shell
composer config --merge --json extra.drupal-lenient.allowed-list '["drupal/simplenews"]'
```

Now, add a module that does [not have a Drupal 12 compatible](https://docs.acquia.com/resources/drupal-deprecation-status/12/projects) release!

```shell
composer require drupal/simplenews
```

🥳 Now you can use [cweagans/composer-patches](https://github.com/cweagans/composer-patches) to patch the module for Drupal 12 compatibility!

Drupal also checks the module's `core_version_requirement` before it installs it. The plugin marks packages in
`allowed-list` as compatible, or every package when `allow-all` is set, so you can install them from the Extend page or
the command line. Rebuild caches after you change `allowed-list`.

## Allowing all packages

If you want to allow all packages to have a lenient Drupal core version constraint, you can set `extra.drupal-lenient.allow-all` to `true`.

```shell
composer config --json extra.drupal-lenient.allow-all true
```

Using `allow-all` allows you to install any package without needing to add it to the `allowed-list`.

## Turning off runtime compatibility

The plugin marks allowed packages as compatible in Drupal, which lets you install them. With `allow-all`, that
covers every extension, including ones that declare an incompatible `core_version_requirement` on purpose. Code that
calls `ModuleExtensionList::checkIncompatibility()` then gets `FALSE` for all of them.

To only loosen the Composer constraint and keep Drupal's own compatibility check, set
`extra.drupal-lenient.runtime-compatibility` to `false`. It defaults to `true`.

```shell
composer config --json extra.drupal-lenient.runtime-compatibility false
```

Rebuild caches after you change it.

## Support when `composer.lock` removed

This plugin must be installed globally if your project's `composer.lock` file is removed.

```shell
composer global config --no-plugins allow-plugins.mglaman/composer-drupal-lenient true
composer global require mglaman/composer-drupal-lenient
```

**Warning**: this means the plugin will run on all Composer commands. This is not recommended, but it is the only way 
the plugin can work when `composer.lock` is removed.
