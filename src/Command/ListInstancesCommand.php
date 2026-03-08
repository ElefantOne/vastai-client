<?php

declare(strict_types=1);

namespace VastAiClient\Command;

use VastAiClient\Application;
use VastAiClient\Console\ArgvInput;
use VastAiClient\Console\Output;
use VastAiClient\Console\TableRenderer;
use VastAiClient\Support\Json;
use VastAiClient\VastAi\VastAiClient;

final class ListInstancesCommand implements CommandInterface
{
    public function __construct(
        private readonly VastAiClient $client,
    ) {
    }

    public function name(): string
    {
        return 'instances:list';
    }

    public function description(): string
    {
        return 'List your Vast.ai instances.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $instances = $this->client->listInstances();
        $instances = array_values(array_filter(
            $instances,
            function (array $instance) use ($input): bool {
                $status = $input->option('status');
                $label = $input->option('label');
                $gpuName = $input->option('gpu-name');

                if ($status !== null && strcasecmp((string) ($instance['actual_status'] ?? ''), $status) !== 0) {
                    return false;
                }

                if ($label !== null && stripos((string) ($instance['label'] ?? ''), $label) === false) {
                    return false;
                }

                if ($gpuName !== null && stripos((string) ($instance['gpu_name'] ?? ''), $gpuName) === false) {
                    return false;
                }

                return true;
            },
        ));

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($instances));

            return 0;
        }

        $rows = [];

        foreach ($instances as $instance) {
            $rows[] = [
                (string) ($instance['id'] ?? ''),
                (string) ($instance['label'] ?? ''),
                (string) ($instance['actual_status'] ?? ''),
                (string) ($instance['gpu_name'] ?? ''),
                (string) ($instance['public_ipaddr'] ?? ''),
                (string) ($instance['image_uuid'] ?? ''),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['ID', 'Label', 'Status', 'GPU', 'Public IP', 'Image'],
                $rows,
            ),
        );

        return 0;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('List instances');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/vastai-client instances:list [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --status=STATUS             Filter by actual_status, for example running.');
        $output->writeln('  --label=TEXT                Filter by instance label substring.');
        $output->writeln('  --gpu-name=TEXT             Filter by GPU name substring.');
        $output->writeln('  --json                      Print raw JSON.');
    }
}
