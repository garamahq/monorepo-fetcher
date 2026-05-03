<?php

namespace Satusdev\RepoFetcher\Command;

use Composer\Command\BaseCommand;
use Satusdev\RepoFetcher\RepoFetcher;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RefreshCommand extends BaseCommand
{
    protected function configure()
    {
        $this->setName('repo-fetcher:refresh')
             ->setDescription('Forcefully refreshes the repository cache.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $fetcher = new RepoFetcher($this->getComposer(), $this->getIO());
        $fetcher->refreshCache();
        return 0;
    }
}
