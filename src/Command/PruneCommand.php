<?php

namespace Satusdev\RepoFetcher\Command;

use Composer\Command\BaseCommand;
use Satusdev\RepoFetcher\RepoFetcher;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class PruneCommand extends BaseCommand
{
    protected function configure()
    {
        $this->setName('repo-fetcher:prune')
             ->setDescription('Removes unused repositories from the cache.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $fetcher = new RepoFetcher($this->getComposer(), $this->getIO());
        $fetcher->pruneCache();
        return 0;
    }
}
