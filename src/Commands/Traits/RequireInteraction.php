<?php

namespace WPGen\Commands\Traits;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Every command collects its answers, and checks the working directory, while
 * asking its questions. With --no-interaction (or --quiet) Symfony skips that
 * step, and the command would go on to write files with empty names in the
 * wrong place, so it is refused before anything is written.
 */
trait RequireInteraction
{
    protected function initialize( InputInterface $input, OutputInterface $output ) {
        if ( ! $input->isInteractive() ) {
            throw new \RuntimeException( $this->getName() . ' asks questions and cannot run with --no-interaction or --quiet. Nothing was written.' );
        }
    }
}
