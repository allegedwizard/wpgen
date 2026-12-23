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

class ComponentTaxonomyCommand extends Command
{
    use LoadOptions,
        MakeIdentifiers,
        ProcessStubFiles,
        CheckIfComponentAlreadyExists,
        CheckWorkingDirectory,
        QueryOptions,
        RegisterClassInConstructor;

    protected $options = [];

    protected static $defaultName = 'component:taxonomy';

    protected function configure() {
        $this
            ->setDescription( 'Add a custom taxonomy to a component.' )
            ->setHelp( 'Add a custom taxonomy to a component.' );
        $this->loadPluginOptions();
    }

    public function interact( InputInterface $input, OutputInterface $output ) {
        $this->requireComponentDirectory( $input, $output );

        // Query options.
        $options = Config::get()->taxonomyOptions();
        $this->querySecondaryOptions( $input, $output, $options );
    }

    public function execute( InputInterface $input, OutputInterface $output ) {

        $stub_path = APP_ROOT . 'stubs/taxonomies/';
        $abstract_stub_path = APP_ROOT . 'stubs/taxonomies/abstract/';
        $abstract_dir = dirname( getcwd() ) . '/Abstract/';

        $this->options['component_name'] = ['value' => $this->getComponentName()];
        $singular = $this->toClassName( $this->options['taxonomy_singular']['value'] );
        $this->options['taxonomy_singular_class'] = ['value' => $singular];

        // Generate abstract base class into src/Abstract/ (skips if already exists).
        if ( !file_exists( $abstract_dir ) ) {
            mkdir( $abstract_dir, 0755, true );
        }
        $this->processFiles( $abstract_stub_path, $abstract_dir, [
            ['source' => 'abstract-taxonomy.php', 'target' => 'AbstractTaxonomy.php'],
        ]);

        $this->processFiles( $stub_path, getcwd() . '/', [
            ['source' => 'taxonomy.php', 'target' => $singular . 'Taxonomy.php'],
        ]);

        // Register post type.
        $file = $this->getComponentName() . 'Component.php';
        $path = getcwd() . '/' . $file;
        if ( !file_exists( $path ) ) {
            $output->writeln( ["<error>$file not found.</error>."] );
        }

        $this->addToComponentConstructor( $input, $output, $singular . 'Taxonomy' );

        return 0;
    }
}