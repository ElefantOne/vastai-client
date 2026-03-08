<?php

declare(strict_types=1);

use VastAiClient\Console\ArgvInput;
use VastAiClient\Exception\CliException;

return [
    'ArgvInput parses the command, flags, repeated options, and defaults' => static function (): void {
        $input = new ArgvInput([
            'bin/vastai-client',
            'instances:list',
            '--status=running',
            '--tag=alpha',
            '--tag=beta',
            '--all',
        ]);

        test_assert_same('instances:list', $input->command());
        test_assert_true($input->hasFlag('all'));
        test_assert_same('running', $input->option('status'));
        test_assert_same('fallback', $input->option('missing', 'fallback'));
        test_assert_same(['alpha', 'beta'], $input->options('tag'));
    },
    'ArgvInput converts integer, boolean, csv, and nullable options' => static function (): void {
        $input = new ArgvInput([
            'bin/vastai-client',
            'instances:create',
            '--disk=3',
            '--vm=yes',
            '--args= train ,, infer ',
        ]);

        test_assert_same(3, $input->intOption('disk', 1));
        test_assert_same(3, $input->nullableIntOption('disk'));
        test_assert_same(true, $input->boolOption('vm'));
        test_assert_same(['train', 'infer'], $input->csvOption('args'));
        test_assert_same(['fallback'], $input->csvOption('missing', ['fallback']));
        test_assert_null($input->boolOption('ssh'));
        test_assert_null($input->nullableIntOption('offer-id'));
    },
    'ArgvInput rejects unexpected positional arguments' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): ArgvInput => new ArgvInput([
                'bin/vastai-client',
                'instances:list',
                'extra-argument',
            ]),
            'Unexpected argument "extra-argument".',
        );
    },
    'ArgvInput rejects invalid integers and booleans' => static function (): void {
        $input = new ArgvInput([
            'bin/vastai-client',
            'instances:create',
            '--disk=three',
            '--vm=maybe',
        ]);

        test_assert_throws(
            CliException::class,
            static fn (): int => $input->nullableIntOption('disk'),
            'Option --disk expects an integer',
        );

        test_assert_throws(
            CliException::class,
            static fn (): ?bool => $input->boolOption('vm'),
            'Option --vm expects a boolean',
        );
    },
    'ArgvInput rejects empty option names' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): ArgvInput => new ArgvInput([
                'bin/vastai-client',
                '--=value',
            ]),
            'Encountered an empty option name.',
        );
    },
];
