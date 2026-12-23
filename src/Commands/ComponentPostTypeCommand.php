<?php

namespace WPGen\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use WPGen\Commands\Traits\CheckIfComponentAlreadyExists;
use WPGen\Commands\Traits\CheckWorkingDirectory;
use WPGen\Commands\Traits\LoadOptions;
use WPGen\Commands\Traits\MakeIdentifiers;
use WPGen\Commands\Traits\ProcessStubFiles;
use WPGen\Commands\Traits\QueryOptions;
use WPGen\Commands\Traits\RegisterClassInConstructor;
use WPGen\Config;

class ComponentPostTypeCommand extends Command
{
    use LoadOptions,
        MakeIdentifiers,
        ProcessStubFiles,
        CheckIfComponentAlreadyExists,
        CheckWorkingDirectory,
        QueryOptions,
        RegisterClassInConstructor;

    protected $options = [];

    protected static $defaultName = 'component:post-type';

    protected function configure() {
        $this
            ->setDescription( 'Add a custom post type to a component.' )
            ->setHelp( 'Add a custom post type to a component.' );
        $this->loadPluginOptions();
    }

    public function interact( InputInterface $input, OutputInterface $output ) {
        $this->requireComponentDirectory( $input, $output );

        $options = Config::get()->postTypeOptions();
        $this->queryOptions( $input, $output, $options );
        $this->confirmOptions( $input, $output, $options );
        $this->mergeOptions( $options );
    }

    public function execute( InputInterface $input, OutputInterface $output ) {

        $this->options['component_name'] = ['value' => $this->getComponentName()];
        $stub_path = APP_ROOT . 'stubs/post-types/';
        $abstract_stub_path = APP_ROOT . 'stubs/post-types/abstract/';
        $abstract_dir = dirname( getcwd() ) . '/Abstract/';

        // The labels may contain spaces ("Book Club"); the class names may not.
        $singular = $this->toClassName( $this->options['post_type_singular']['value'] );
        $plural = $this->toClassName( $this->options['post_type_plural']['value'] );
        $this->options['post_type_singular_class'] = ['value' => $singular];
        $this->options['post_type_plural_class'] = ['value' => $plural];
        $create_list_table = $this->options['create_list_table']['value'] ?? true;

        // Generate abstract base classes into src/Abstract/ (skips existing files).
        if ( !file_exists( $abstract_dir ) ) {
            mkdir( $abstract_dir, 0755, true );
        }

        $abstract_files = [
            ['source' => 'abstract-post-type.php',            'target' => 'AbstractPostType.php'],
            ['source' => 'abstract-post-type-model.php',      'target' => 'AbstractPostTypeModel.php'],
            ['source' => 'abstract-post-type-list-table.php', 'target' => 'AbstractPostTypeListTable.php'],
        ];
        $this->processFiles( $abstract_stub_path, $abstract_dir, $abstract_files );

        // Generate concrete post type files into the component directory.
        $files = [
            ['source' => 'post-type.php',       'target' => $singular . 'PostType.php'],
            ['source' => 'post-type-model.php',  'target' => $plural . '.php'],
        ];

        if ( $create_list_table ) {
            $files[] = ['source' => 'post-type-list-table.php', 'target' => $singular . 'PostTypeListTableFilter.php'];
        }

        $this->processFiles( $stub_path, getcwd() . '/', $files );

        // Register classes in component constructor.
        $file = $this->getComponentName() . 'Component.php';
        $path = getcwd() . '/' . $file;
        if ( !file_exists( $path ) ) {
            $output->writeln( ["<error>$file not found.</error>."] );
        }

        $this->addToComponentConstructor( $input, $output, $singular . 'PostType' );

        if ( $create_list_table ) {
            $this->addToComponentConstructor( $input, $output, $singular . 'PostTypeListTableFilter' );
        }

        return 0;
    }
}
