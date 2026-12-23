<?php
namespace WPGen\Commands\Traits;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

trait CheckWorkingDirectory
{
    /**
     * Are we in a generated plugin root directory?
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     */
    protected function isWPGenPluginDirectory( InputInterface $input, OutputInterface $output ) {

        // Path to plugin configuration.
        $json_path = getcwd() . '/wpgen.config.json';

        if ( ! file_exists( $json_path ) ) {
            $output->write( "<error>\nError: cannot locate wpgen.config.json. \nRun command from plugin root directory.</error>" );
            exit( 1 );
        }
    }

    /**
     * Check if the script is being executed form a 'plugins' directory.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     */
    protected function isWPPluginsDirectory( InputInterface $input, OutputInterface $output ) {
        $cwd = getcwd();
        if (
            false === strpos( $cwd, '/plugins' ) &&
            false === strpos( $cwd, '\plugins' )
        ) {
            $helper = $this->getHelper( 'question' );
            $question = new ConfirmationQuestion( 'You do not appear to be in a WordPress plugin directory. Continue? (y/n)', false );
            if ( !$helper->ask( $input, $output, $question ) ) {
                $output->write( 'Quitting...' );
                exit;
            }
        }
    }

    public function getComponentName( $cwd = null ) {
        $component = '';
        if ( ! $cwd ) {
            $cwd = getcwd();
        }
        $files = scandir( $cwd );
        foreach( $files as $file ) {
            if ( false !== strpos( $file, 'Component.php' ) ) {
                $component = str_replace( 'Component.php', '', $file );
            }
        }
        return $component;
    }

    protected function isComponentDirectory( InputInterface $input, OutputInterface $output ) {
        return ! empty( $this->getComponentName() );
    }

    /**
     * Stop unless the command runs from a component directory (src/{Name}/)
     * of a generated plugin. Going on would write a class with no namespace
     * and an Abstract directory next to whatever directory this is.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     */
    protected function requireComponentDirectory( InputInterface $input, OutputInterface $output ) {
        if ( ! $this->isComponentDirectory( $input, $output ) ) {
            $output->writeln( ['<error>Command must be run from within a component directory.</error>'] );
            exit( 1 );
        }

        // The same places LoadOptions reads the configuration from.
        foreach ( ['', '/..', '/../..'] as $up ) {
            if ( file_exists( getcwd() . $up . '/wpgen.config.json' ) ) {
                return;
            }
        }

        $output->writeln( ['<error>Error: cannot locate wpgen.config.json for this component.</error>'] );
        exit( 1 );
    }
}