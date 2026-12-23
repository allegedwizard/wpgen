<?php

namespace WPGen\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use WPGen\Commands\Traits\CheckWorkingDirectory;
use WPGen\Commands\Traits\LoadOptions;
use WPGen\Commands\Traits\MakeIdentifiers;
use WPGen\Commands\Traits\ProcessStubFiles;
use WPGen\Commands\Traits\QueryOptions;
use WPGen\Commands\Traits\RegisterClassInConstructor;
use WPGen\Config;

class ComponentRestControllerCommand extends Command
{
    use LoadOptions,
        MakeIdentifiers,
        ProcessStubFiles,
        CheckWorkingDirectory,
        QueryOptions,
        RegisterClassInConstructor;

    protected $options = [];

    protected static $defaultName = 'component:rest-controller';

    protected function configure() {
        $this
            ->setDescription( 'Add a REST API controller to a component.' )
            ->setHelp( 'Generates an AbstractRestController base class and a concrete REST controller extending it.' );
        $this->loadPluginOptions();
    }

    public function interact( InputInterface $input, OutputInterface $output ) {
        $this->requireComponentDirectory( $input, $output );

        $options = Config::get()->restControllerOptions();
        $this->queryOptions( $input, $output, $options );
        $this->confirmOptions( $input, $output, $options );
        $this->mergeOptions( $options );
    }

    public function execute( InputInterface $input, OutputInterface $output ) {

        $this->options['component_name'] = ['value' => $this->getComponentName()];

        // The route base is written into a route string: keep it free of slashes.
        $this->options['route_base']['value'] = trim( $this->options['route_base']['value'], '/' );

        $stub_path          = APP_ROOT . 'stubs/rest-controller/';
        $abstract_stub_path = APP_ROOT . 'stubs/rest-controller/abstract/';
        $abstract_dir       = dirname( getcwd() ) . '/Abstract/';

        $controller_class = $this->toClassName( $this->options['controller_class']['value'] );
        $this->options['controller_class']['value'] = $controller_class;

        // Generate AbstractRestController into src/Abstract/ (skips if already exists).
        if ( !file_exists( $abstract_dir ) ) {
            mkdir( $abstract_dir, 0755, true );
        }
        $this->processFiles( $abstract_stub_path, $abstract_dir, [
            ['source' => 'abstract-rest-controller.php', 'target' => 'AbstractRestController.php'],
        ]);

        // Generate the concrete controller into the component directory.
        $this->processFiles( $stub_path, getcwd() . '/', [
            ['source' => 'rest-controller.php', 'target' => $controller_class . 'RestController.php'],
        ]);

        $this->addToComponentConstructor( $input, $output, $controller_class . 'RestController' );

        return 0;
    }
}
