<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App;

use Wexample\SymfonyContent\WexampleSymfonyContentBundle;
use Wexample\SymfonyIdea\WexampleSymfonyIdeaBundle;
use Wexample\SymfonyTesting\Tests\Fixtures\AbstractFixtureKernel;

class AppKernel extends AbstractFixtureKernel
{
    protected function getFixtureDir(): string
    {
        return __DIR__;
    }

    protected function getExtraBundles(): iterable
    {
        return [
            new WexampleSymfonyContentBundle(),
            new WexampleSymfonyIdeaBundle(),
        ];
    }

    protected function getConfigFiles(): array
    {
        return [__DIR__.'/config/config.yaml'];
    }
}
