<?php

declare(strict_types=1);

namespace VastAiClient\Command;

use ValueError;
use VastAiClient\Application;
use VastAiClient\Console\ArgvInput;
use VastAiClient\Console\Output;
use VastAiClient\Console\TableRenderer;
use VastAiClient\Exception\CliException;
use VastAiClient\Support\Json;
use VastAiClient\VastAi\VastAiClient;

final class ListOffersCommand implements CommandInterface
{
    public function __construct(
        private readonly VastAiClient $client,
    ) {
    }

    public function name(): string
    {
        return 'offers:list';
    }

    public function description(): string
    {
        return 'Search Vast.ai marketplace offers.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $offers = $this->client->searchOffers(
            filters: $this->buildFilters($input),
            order: $this->parseOrder($input->options('order')),
            limit: $input->intOption('limit', 25),
        );

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($offers));

            return 0;
        }

        $rows = [];

        foreach ($offers as $offer) {
            $gpuRamMb = (float) ($offer['gpu_ram'] ?? 0);

            $rows[] = [
                (string) ($offer['offer_id'] ?? ''),
                (string) ($offer['gpu_name'] ?? ''),
                (string) ($offer['num_gpus'] ?? ''),
                $gpuRamMb > 0 ? number_format($gpuRamMb / 1024, 1) : '',
                (string) ($offer['disk_space'] ?? ''),
                (string) ($offer['dph_total'] ?? ''),
                (string) ($offer['reliability'] ?? ''),
                (string) ($offer['verified'] ?? ''),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['Offer ID', 'GPU', 'GPUs', 'GPU RAM (GB)', 'Disk (GB)', '$/hr', 'Reliability', 'Verified'],
                $rows,
            ),
        );

        return 0;
    }

    /**
     * @return array<string, array<string, bool|float|int|string>>
     */
    private function buildFilters(ArgvInput $input): array
    {
        $filters = [
            'rentable' => ['eq' => $input->boolOption('rentable') ?? true],
            'rented' => ['eq' => $input->boolOption('rented') ?? false],
        ];

        if (($gpuName = $input->option('gpu-name')) !== null) {
            $filters['gpu_name'] = ['eq' => $gpuName];
        }

        if (($numGpus = $input->nullableIntOption('num-gpus')) !== null) {
            $filters['num_gpus'] = ['eq' => $numGpus];
        }

        if (($minGpuRam = $input->nullableIntOption('min-gpu-ram')) !== null) {
            $filters['gpu_ram'] = ['gte' => $minGpuRam];
        }

        if (($minDisk = $input->nullableIntOption('min-disk')) !== null) {
            $filters['disk_space'] = ['gte' => $minDisk];
        }

        if (($directPorts = $input->nullableIntOption('direct-port-count')) !== null) {
            $filters['direct_port_count'] = ['gte' => $directPorts];
        }

        if (($minReliability = $this->nullableFloatOption($input, 'min-reliability')) !== null) {
            $filters['reliability'] = ['gte' => $minReliability];
        }

        if (($type = $input->option('type')) !== null) {
            $filters['type'] = ['eq' => $this->normalizeOfferType($type)];
        }

        if (($verified = $input->option('verified')) !== null) {
            $filters['verified'] = ['eq' => $this->parseBooleanOrString($verified)];
        }

        return $filters;
    }

    private function nullableFloatOption(ArgvInput $input, string $name): ?float
    {
        $value = $input->option($name);

        if ($value === null) {
            return null;
        }

        if (!is_numeric($value)) {
            throw new CliException(sprintf('Option --%s expects a number, got "%s".', $name, $value));
        }

        return (float) $value;
    }

    /**
     * @param list<string> $entries
     * @return list<array{0: string, 1: string}>
     */
    private function parseOrder(array $entries): array
    {
        if ($entries === []) {
            return [['dph_total', 'asc']];
        }

        $order = [];

        foreach ($entries as $entry) {
            $parts = explode(':', $entry, 2);
            $field = trim($parts[0]);
            $direction = strtolower(trim($parts[1] ?? 'asc'));

            if ($field === '') {
                throw new CliException(sprintf('Option --order expects FIELD[:asc|desc], got "%s".', $entry));
            }

            if ($direction !== 'asc' && $direction !== 'desc') {
                throw new CliException(sprintf('Option --order expects asc or desc, got "%s".', $direction));
            }

            $order[] = [$field, $direction];
        }

        return $order;
    }

    private function parseBooleanOrString(string $value): bool|string
    {
        return match (strtolower($value)) {
            '1', 'true', 'yes', 'on' => true,
            '0', 'false', 'no', 'off' => false,
            default => $value,
        };
    }

    private function normalizeOfferType(string $value): string
    {
        return match (strtolower($value)) {
            'bid' => 'bid',
            'reserved' => 'reserved',
            'ondemand', 'on-demand' => 'ondemand',
            default => throw new CliException(
                sprintf('Option --type expects bid, ondemand, or reserved, got "%s".', $value),
                previous: new ValueError($value),
            ),
        };
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('Search marketplace offers');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/vastai-client offers:list [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --gpu-name=NAME             Filter by exact GPU name.');
        $output->writeln('  --num-gpus=COUNT            Filter by GPU count.');
        $output->writeln('  --min-gpu-ram=MB            Minimum GPU RAM in MB.');
        $output->writeln('  --min-disk=GB               Minimum disk space in GB.');
        $output->writeln('  --direct-port-count=COUNT   Minimum direct port count.');
        $output->writeln('  --min-reliability=VALUE     Minimum reliability score.');
        $output->writeln('  --type=TYPE                 bid, ondemand, or reserved.');
        $output->writeln('  --verified=VALUE            Boolean or verification label.');
        $output->writeln('  --rentable=true             Include only rentable offers. Default: true.');
        $output->writeln('  --rented=false              Include already-rented offers. Default: false.');
        $output->writeln('  --order=FIELD:DIR           Repeatable sort entry. Default: dph_total:asc.');
        $output->writeln('  --limit=COUNT               Number of offers to fetch. Default: 25.');
        $output->writeln('  --json                      Print raw JSON.');
    }
}
