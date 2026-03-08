<?php

declare(strict_types=1);

use VastAiClient\VastAi\CreateInstanceRequest;

return [
    'CreateInstanceRequest::fromArray normalizes snake_case and camelCase keys' => static function (): void {
        $request = CreateInstanceRequest::fromArray([
            'offerId' => '321',
            'image' => 'nvidia/cuda:12.3.2-base-ubuntu22.04',
            'disk' => '64',
            'label' => 'trainer',
            'env' => ['TOKEN' => 123, 'MODE' => 'test'],
            'args' => ['--serve', 8080],
            'cancelUnavail' => true,
            'force' => false,
            'imageLogin' => 'user:pass',
            'jupyterDir' => '/workspace',
            'onstart' => 'echo ready',
            'price' => '0.45',
            'pythonUtf8' => true,
            'runtype' => 'ssh',
            'ssh' => true,
            'targetState' => 'running',
            'templateHashId' => 'template-1',
            'useJupyterLab' => true,
            'user' => 'root',
            'vm' => false,
            'volumeInfo' => [
                'volume_id' => 99,
                'mount_path' => '/data',
                'size' => 40,
            ],
        ]);

        test_assert_same(321, $request->offerId);
        test_assert_same('nvidia/cuda:12.3.2-base-ubuntu22.04', $request->image);
        test_assert_same(64, $request->disk);
        test_assert_same('trainer', $request->label);
        test_assert_same('-e TOKEN=123 -e MODE=test', $request->env);
        test_assert_same(['--serve', '8080'], $request->args);
        test_assert_true($request->cancelUnavail ?? false);
        test_assert_false($request->force ?? true);
        test_assert_same('user:pass', $request->imageLogin);
        test_assert_same('/workspace', $request->jupyterDir);
        test_assert_same('echo ready', $request->onstart);
        test_assert_same(0.45, $request->price);
        test_assert_true($request->pythonUtf8 ?? false);
        test_assert_same('ssh', $request->runtype);
        test_assert_true($request->ssh ?? false);
        test_assert_same('running', $request->targetState);
        test_assert_same('template-1', $request->templateHashId);
        test_assert_true($request->useJupyterLab ?? false);
        test_assert_same('root', $request->user);
        test_assert_false($request->vm ?? true);
        test_assert_same(
            [
                'volume_id' => 99,
                'mount_path' => '/data',
                'size' => 40,
            ],
            $request->volumeInfo,
        );
    },
    'CreateInstanceRequest::toArray omits empty optional fields and maps API keys' => static function (): void {
        $request = new CreateInstanceRequest(
            offerId: 321,
            image: 'nvidia/cuda:12.3.2-base-ubuntu22.04',
            disk: 64,
            label: 'trainer',
            env: '-e TOKEN=secret -p 8080:8080/tcp',
            args: ['--serve'],
            cancelUnavail: true,
            force: false,
            imageLogin: 'user:pass',
            jupyterDir: '/workspace',
            onstart: 'echo ready',
            price: 0.45,
            pythonUtf8: true,
            runtype: 'ssh',
            ssh: true,
            targetState: 'running',
            templateHashId: 'template-1',
            useJupyterLab: true,
            user: 'root',
            vm: false,
            volumeInfo: [
                'volume_id' => 'volume-1',
                'mount_path' => '/data',
            ],
        );

        test_assert_same([
            'image' => 'nvidia/cuda:12.3.2-base-ubuntu22.04',
            'disk' => 64,
            'label' => 'trainer',
            'env' => '-e TOKEN=secret -p 8080:8080/tcp',
            'args' => ['--serve'],
            'cancel_unavail' => true,
            'force' => false,
            'image_login' => 'user:pass',
            'jupyter_dir' => '/workspace',
            'onstart' => 'echo ready',
            'price' => 0.45,
            'python_utf8' => true,
            'runtype' => 'ssh',
            'ssh' => true,
            'target_state' => 'running',
            'template_hash_id' => 'template-1',
            'use_jupyter_lab' => true,
            'user' => 'root',
            'vm' => false,
            'volume_info' => [
                'volume_id' => 'volume-1',
                'mount_path' => '/data',
            ],
        ], $request->toArray());
    },
    'CreateInstanceRequest::toArray keeps the payload minimal when optionals are empty' => static function (): void {
        $request = new CreateInstanceRequest(
            offerId: 321,
            image: 'nvidia/cuda:12.3.2-base-ubuntu22.04',
        );

        test_assert_same([
            'image' => 'nvidia/cuda:12.3.2-base-ubuntu22.04',
            'disk' => 32,
        ], $request->toArray());
    },
];
