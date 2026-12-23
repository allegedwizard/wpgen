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

class ComponentTaxonomyCustomFieldsCommand extends Command
{
    use LoadOptions,
        MakeIdentifiers,
        ProcessStubFiles,
        CheckIfComponentAlreadyExists,
        CheckWorkingDirectory,
        QueryOptions,
        RegisterClassInConstructor;

    protected $options = [];

    protected static $defaultName = 'component:taxonomy-custom-fields';

    protected function configure() {
        $this
            ->setDescription( 'Add a taxonomy custom fields class to a component.' )
            ->setHelp( 'Add a taxonomy custom fields class to a component.' );
        $this->loadPluginOptions();
    }

    public function interact( InputInterface $input, OutputInterface $output ) {
        $this->requireComponentDirectory( $input, $output );

        // Query options.
        $options = Config::get()->taxonomyCustomFieldsOptions();
        $this->querySecondaryOptions( $input, $output, $options );
    }

    public function execute( InputInterface $input, OutputInterface $output ) {

        $stub_path = APP_ROOT . 'stubs/taxonomies/';
        $this->options['component_name'] = ['value' => $this->getComponentName()];
        $singular = $this->toClassName( $this->options['taxonomy_singular']['value'] );
        $this->options['taxonomy_singular_class'] = ['value' => $singular];

        $files = [
            [
                'source' => 'taxonomy-custom-fields.php',
                'target' => $singular . 'TaxonomyCustomFields.php',
            ]
        ];

        $this->processFiles( $stub_path, getcwd() . '/', $files );

        // Register post type.
        $file = $this->getComponentName() . 'Component.php';
        $path = getcwd() . '/' . $file;
        if ( !file_exists( $path ) ) {
            $output->writeln( ["<error>$file not found.</error>."] );
        }

        $this->addToComponentConstructor( $input, $output, $singular . 'TaxonomyCustomFields' );

        return 0;
    }
}