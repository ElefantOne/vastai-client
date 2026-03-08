<?php

declare(strict_types=1);

namespace VastAiClient\Command;

use VastAiClient\Application;
use VastAiClient\Console\ArgvInput;
use VastAiClient\Console\Output;
use VastAiClient\Exception\CliException;
use VastAiClient\Support\Json;
use VastAiClient\VastAi\CreateInstanceRequest;
use VastAiClient\VastAi\VastAiClient;

final class CreateInstanceCommand implements CommandInterface
{
    public function __construct(
        private readonly VastAiClient $client,
    ) {
    }

    public function name(): string
    {
        return 'instances:create';
    }

    public function description(): string
    {
        return 'Create a new Vast.ai instance from an offer.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $request = $this->createRequest($input);
        $result = $this->client->createInstance($request);

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($result));

            return 0;
        }

        $output->writeln('Instance creation request submitted.');
        $output->writeln(sprintf('Contract ID: %s', (string) ($result['new_contract'] ?? 'unknown')));
        $output->writeln(sprintf('Offer ID: %d', $request->offerId));
        $output->writeln(sprintf('Label: %s', $request->label === '' ? '-' : $request->label));
        $output->writeln(sprintf('Image: %s', $request->image));

        return 0;
    }

    private function createRequest(ArgvInput $input): CreateInstanceRequest
    {
        $payloadPath = $input->option('payload');

        if ($payloadPath !== null) {
            if (!is_file($payloadPath)) {
                throw new CliException(sprintf('Payload file "%s" does not exist.', $payloadPath));
            }

            $contents = file_get_contents($payloadPath);

            if ($contents === false) {
                throw new CliException(sprintf('Failed to read payload file "%s".', $payloadPath));
            }

            /** @var array<string, mixed> $payload */
            $payload = Json::decode($contents);

            return CreateInstanceRequest::fromArray($payload);
        }

        $offerId = $input->nullableIntOption('offer-id');
        $image = $input->option('image');

        if ($offerId === null || $image === null) {
            throw new CliException(
                'Either provide --payload=/path/to/file.json or set --offer-id and --image.',
            );
        }

        $args = $input->csvOption('args');
        $envParts = [];

        foreach ($input->options('env') as $entry) {
            [$key, $value] = $this->splitKeyValue($entry, '--env');
            $envParts[] = sprintf('-e %s=%s', $key, $value);
        }

        foreach ($input->options('port') as $entry) {
            $envParts[] = sprintf('-p %s', $entry);
        }

        foreach ($input->options('docker-option') as $entry) {
            $envParts[] = $entry;
        }

        $rawEnv = $input->option('env-string');

        if ($rawEnv !== null && $rawEnv !== '') {
            array_unshift($envParts, $rawEnv);
        }

        $volumeInfo = $this->buildVolumeInfo($input);

        return new CreateInstanceRequest(
            offerId: $offerId,
            image: $image,
            disk: $input->intOption('disk', 32),
            label: $input->option('label', ''),
            env: trim(implode(' ', array_filter($envParts, static fn (string $value): bool => $value !== ''))),
            args: $args,
            cancelUnavail: $input->boolOption('cancel-unavail'),
            force: $input->boolOption('force'),
            imageLogin: $input->option('image-login'),
            jupyterDir: $input->option('jupyter-dir'),
            onstart: $input->option('onstart'),
            price: $this->nullableFloatOption($input, 'price'),
            pythonUtf8: $input->boolOption('python-utf8'),
            runtype: $input->option('runtype'),
            ssh: $input->boolOption('ssh'),
            targetState: $input->option('target-state'),
            templateHashId: $input->option('template-hash-id'),
            useJupyterLab: $input->boolOption('jupyter-lab'),
            user: $input->option('user'),
            vm: $input->boolOption('vm'),
            volumeInfo: $volumeInfo,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitKeyValue(string $input, string $optionName): array
    {
        $parts = explode('=', $input, 2);

        if (count($parts) !== 2 || $parts[0] === '') {
            throw new CliException(sprintf('%s expects KEY=VALUE, got "%s".', $optionName, $input));
        }

        return [$parts[0], $parts[1]];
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
     * @return array<string, mixed>|null
     */
    private function buildVolumeInfo(ArgvInput $input): ?array
    {
        $volumeId = $input->option('volume-id');
        $volumeSize = $input->nullableIntOption('volume-size');
        $mountPath = $input->option('volume-mount-path');
        $createNew = $input->boolOption('create-new-volume');

        if ($volumeId === null && $volumeSize === null && $mountPath === null && $createNew === null) {
            return null;
        }

        $volumeInfo = [];

        if ($volumeId !== null) {
            $volumeInfo['volume_id'] = $volumeId;
        }

        if ($volumeSize !== null) {
            $volumeInfo['size'] = $volumeSize;
        }

        if ($mountPath !== null) {
            $volumeInfo['mount_path'] = $mountPath;
        }

        if ($createNew !== null) {
            $volumeInfo['create_new'] = $createNew;
        }

        return $volumeInfo;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('Create a new instance');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/vastai-client instances:create --payload=examples/create-instance.json');
        $output->writeln('  bin/vastai-client instances:create --offer-id=123456 --image=nvidia/cuda:12.3.2-base-ubuntu22.04 [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --payload=FILE              Load the full request payload from a JSON file.');
        $output->writeln('  --offer-id=ID               Vast.ai offer ID.');
        $output->writeln('  --image=IMAGE               Container image.');
        $output->writeln('  --disk=GB                   Container disk size in GB. Default: 32.');
        $output->writeln('  --label=LABEL               Instance label shown in Vast.ai.');
        $output->writeln('  --runtype=TYPE              Runtime type, for example ssh or jupyter.');
        $output->writeln('  --target-state=STATE        Desired target state, for example running.');
        $output->writeln('  --price=USD                 Bid price override.');
        $output->writeln('  --onstart=CMD               On-start command.');
        $output->writeln('  --args=LIST                 Comma-separated runtime args.');
        $output->writeln('  --env=KEY=VALUE             Repeatable environment variable; rendered as Docker flags.');
        $output->writeln('  --port=SPEC                 Repeatable Docker port mapping, for example 8080:8080/tcp.');
        $output->writeln('  --docker-option=VALUE       Repeatable raw Docker option appended to env.');
        $output->writeln('  --env-string=VALUE          Raw env string sent directly to Vast.ai.');
        $output->writeln('  --cancel-unavail=true       Cancel if the offer becomes unavailable.');
        $output->writeln('  --force=true                Force create even when checks fail.');
        $output->writeln('  --ssh=true                  Enable SSH mode.');
        $output->writeln('  --jupyter-lab=true          Enable JupyterLab mode.');
        $output->writeln('  --jupyter-dir=PATH          Jupyter working directory.');
        $output->writeln('  --python-utf8=true          Enable Python UTF-8 mode.');
        $output->writeln('  --template-hash-id=ID       Launch from a Vast.ai template hash.');
        $output->writeln('  --image-login=USER:PASS     Registry login for private images.');
        $output->writeln('  --user=USER                 Container user override.');
        $output->writeln('  --vm=true                   Request VM mode.');
        $output->writeln('  --volume-id=ID              Attach an existing volume.');
        $output->writeln('  --volume-size=GB            Create or resize a volume.');
        $output->writeln('  --volume-mount-path=PATH    Volume mount path.');
        $output->writeln('  --create-new-volume=true    Create a new volume in volume_info.');
        $output->writeln('  --json                      Print the raw JSON response.');
    }
}
