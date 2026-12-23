# wpgen

A command line generator for WordPress plugins. It asks a few questions and
writes the files: a complete plugin, or one new part of an existing plugin.
wpgen runs on your machine only; the generated plugin does not depend on it.

## Requirements

- [php](http://php.net) 8.4 or newer
- [nodejs](https://nodejs.org/en/download/)
- [composer](https://getcomposer.org/)

## Installation

**Windows**

1. Clone the repo
1. Run 'composer install' in the repo root directory
1. Add the repo directory to your system's PATH

**Mac**

Ensure composer is installed via:

```bash
brew install composer
```

Clone the repo, run composer install, and chmod the wpgen file so that it is executable.

```bash
git clone https://github.com/allegedwizard/wpgen.git
cd wpgen
composer install
chmod 755 wpgen
```

Create an alias for the wpgen executable by editing or creating ```~/.bashrc``` and adding the following:

```
alias wpgen='/absolute/path/to/wpgen/wpgen' 
```

Then restart your terminal and run ```wpgen``` to verify successful installation.


## Create Plugin

In order to use **wpgen**, first create a plugin.

Navigate to your WordPress plugins directory, then run:

```
wpgen create:plugin
```

This creates a basic plugin architecture with a namespace of your choice.  

A *wpgen.config.json* file is created in the plugin root 
directory. This file is **required** for all component functionality. 
Do not delete it.

Once your base plugin is generated, go to the new plugin directory and run:
 
```
composer install
```

Then, run wpgen to get a list of commands.

** create: prefixed commands must run from the plugin root directory.

** component: prefixed commands must be run from the specific component directory.

Generated files are never overwritten: a file that already exists is skipped.
Delete it first to generate it again.

## Commands

Run `create:plugin` from the WordPress plugins directory, the other `create:`
commands from the plugin root, and `component:` commands from a component
directory (for example `src/Events`).

| Command | What it generates |
|---|---|
| `config` | Default answers (author, vendor name) for new plugins |
| `create:plugin` | A new plugin, with its webpack build |
| `create:component` | A component: one folder and class for one concept |
| `create:admin` | A settings page with a first tab, and a settings helper class |
| `create:email` | An emails component, its base class and an example email |
| `create:block` | A Gutenberg block |
| `create:pattern` | A Gutenberg block pattern |
| `create:elementor-module` | An Elementor widget |
| `create:bb-module` | A Beaver Builder module |
| `create:bb-settings-form` | A Beaver Builder settings form |
| `create:gravity-forms` | A Gravity Forms feed add-on |
| `create:theme-component` | A theme helper class |
| `create:webpack` | The webpack build, for a plugin that lacks it |
| `component:post-type` | A custom post type and its model class |
| `component:post-type-list-table` | Columns and filters for a post type's list table |
| `component:taxonomy` | A custom taxonomy |
| `component:taxonomy-custom-fields` | Fields on a taxonomy's term screens |
| `component:meta-box` | A meta box |
| `component:user-meta` | Fields on the user profile screen |
| `component:user-list-table` | Columns for the Users list table |
| `component:ajax-controller` | An AJAX controller |
| `component:rest-controller` | A REST API controller |
| `component:http-api` | A client for an external HTTP API |

Settings pages and meta boxes draw their fields with
[wp-admin-options](https://github.com/allegedwizard/wp-admin-options).

The templates are plain files in `stubs/`; values such as `{{ plugin_namespace }}`
are replaced with your answers. The questions are defined in `config/`.

## REST API Controller

From a component directory:

```
wpgen component:rest-controller
```

Generates `{Name}RestController` in the component (extending
`AbstractRestController`, which is created in `src/Abstract/` on first use)
and registers it in the component constructor. Routes register under
`/wp-json/{text-domain}/v1/`; they are public unless a permission callback is
passed to `register_route()`.

## Gravity Forms Add-On

From the plugin root:

```
wpgen create:gravity-forms
```

Generates `src/GravityForms/` with a `GFFeedAddOn` subclass (feed list, feed
settings with a generic field map and conditional logic, `process_feed()`
writing entry notes), an entry-note avatar filter, and optionally a
Forms > Settings tab backed by a Settings helper (API URL + key, with a
`{PREFIX}API_KEY` constant override). Requires Gravity Forms 2.5+ on the site.

## Tests

```
php tests/run.php            all tests, about 15 seconds
php tests/run.php names      only the files whose name contains "names"
```

The tests run every command in a temporary folder with the answers typed in,
check the files it writes, and load the generated plugin against a small
stand-in for WordPress. They need no site and no network, and leave your
`defaults.json` alone. A new command must be added to `tests/test-commands.php`.

## License

MIT. See [LICENSE](LICENSE).
