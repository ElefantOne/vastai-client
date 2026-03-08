<?php

declare(strict_types=1);

namespace VastAiClient\Command;

use VastAiClient\Application;
use VastAiClient\Console\ArgvInput;
use VastAiClient\Console\Output;
use VastAiClient\Exception\CliException;
use VastAiClient\VastAi\VastAiClient;

final class DestroyInstanceCommand implements CommandInterface
{
    public function __construct(
        private readonly VastAiClient $client,
    ) {
    }

    public function name(): string
    {
        return 'instances:destroy';
    }

    public function description(): string
    {
        return 'Destroy an existing Vast.ai instance by ID.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $output->writeln('Usage: bin/vastai-client instances:destroy --id=<instance-id>');

            return 0;
        }

        $instanceId = $input->option('id');

        if ($instanceId === null) {
            throw new CliException('Missing required option --id.');
        }

        $this->client->destroyInstance($instanceId);
        $output->writeln(sprintf('Destroyed instance %s.', $instanceId));

        return 0;
    }
}
