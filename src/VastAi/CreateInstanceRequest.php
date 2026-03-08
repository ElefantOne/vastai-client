<?php

declare(strict_types=1);

namespace VastAiClient\VastAi;

final class CreateInstanceRequest
{
    /**
     * @param list<string> $args
     * @param array<string, mixed>|null $volumeInfo
     */
    public function __construct(
        public readonly int $offerId,
        public readonly string $image,
        public readonly int $disk = 32,
        public readonly string $label = '',
        public readonly string $env = '',
        public readonly array $args = [],
        public readonly ?bool $cancelUnavail = null,
        public readonly ?bool $force = null,
        public readonly ?string $imageLogin = null,
        public readonly ?string $jupyterDir = null,
        public readonly ?string $onstart = null,
        public readonly ?float $price = null,
        public readonly ?bool $pythonUtf8 = null,
        public readonly ?string $runtype = null,
        public readonly ?bool $ssh = null,
        public readonly ?string $targetState = null,
        public readonly ?string $templateHashId = null,
        public readonly ?bool $useJupyterLab = null,
        public readonly ?string $user = null,
        public readonly ?bool $vm = null,
        public readonly ?array $volumeInfo = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $env = self::stringOrDockerFlags(self::read($payload, 'env'));

        return new self(
            offerId: (int) self::read($payload, 'offer_id', 'offerId'),
            image: (string) self::read($payload, 'image'),
            disk: (int) (self::read($payload, 'disk') ?? 32),
            label: (string) (self::read($payload, 'label') ?? ''),
            env: $env,
            args: self::stringList(self::read($payload, 'args') ?? []),
            cancelUnavail: self::nullableBool(self::read($payload, 'cancel_unavail', 'cancelUnavail')),
            force: self::nullableBool(self::read($payload, 'force')),
            imageLogin: self::nullableString(self::read($payload, 'image_login', 'imageLogin')),
            jupyterDir: self::nullableString(self::read($payload, 'jupyter_dir', 'jupyterDir')),
            onstart: self::nullableString(self::read($payload, 'onstart')),
            price: self::nullableFloat(self::read($payload, 'price')),
            pythonUtf8: self::nullableBool(self::read($payload, 'python_utf8', 'pythonUtf8')),
            runtype: self::nullableString(self::read($payload, 'runtype')),
            ssh: self::nullableBool(self::read($payload, 'ssh')),
            targetState: self::nullableString(self::read($payload, 'target_state', 'targetState')),
            templateHashId: self::nullableString(self::read($payload, 'template_hash_id', 'templateHashId')),
            useJupyterLab: self::nullableBool(self::read($payload, 'use_jupyter_lab', 'useJupyterLab')),
            user: self::nullableString(self::read($payload, 'user')),
            vm: self::nullableBool(self::read($payload, 'vm')),
            volumeInfo: self::mapOrNull(self::read($payload, 'volume_info', 'volumeInfo')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'image' => $this->image,
            'disk' => $this->disk,
        ];

        if ($this->label !== '') {
            $payload['label'] = $this->label;
        }

        if ($this->env !== '') {
            $payload['env'] = $this->env;
        }

        if ($this->args !== []) {
            $payload['args'] = $this->args;
        }

        if ($this->cancelUnavail !== null) {
            $payload['cancel_unavail'] = $this->cancelUnavail;
        }

        if ($this->force !== null) {
            $payload['force'] = $this->force;
        }

        if ($this->imageLogin !== null) {
            $payload['image_login'] = $this->imageLogin;
        }

        if ($this->jupyterDir !== null) {
            $payload['jupyter_dir'] = $this->jupyterDir;
        }

        if ($this->onstart !== null) {
            $payload['onstart'] = $this->onstart;
        }

        if ($this->price !== null) {
            $payload['price'] = $this->price;
        }

        if ($this->pythonUtf8 !== null) {
            $payload['python_utf8'] = $this->pythonUtf8;
        }

        if ($this->runtype !== null) {
            $payload['runtype'] = $this->runtype;
        }

        if ($this->ssh !== null) {
            $payload['ssh'] = $this->ssh;
        }

        if ($this->targetState !== null) {
            $payload['target_state'] = $this->targetState;
        }

        if ($this->templateHashId !== null) {
            $payload['template_hash_id'] = $this->templateHashId;
        }

        if ($this->useJupyterLab !== null) {
            $payload['use_jupyter_lab'] = $this->useJupyterLab;
        }

        if ($this->user !== null) {
            $payload['user'] = $this->user;
        }

        if ($this->vm !== null) {
            $payload['vm'] = $this->vm;
        }

        if ($this->volumeInfo !== null && $this->volumeInfo !== []) {
            $payload['volume_info'] = $this->volumeInfo;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function read(array $payload, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload)) {
                return $payload[$key];
            }
        }

        return null;
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $item): string => (string) $item, $value));
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function nullableBool(mixed $value): ?bool
    {
        return $value === null ? null : (bool) $value;
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>|null
     */
    private static function mapOrNull(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];

        foreach ($value as $key => $item) {
            $result[(string) $key] = $item;
        }

        return $result;
    }

    private static function stringOrDockerFlags(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (!is_array($value)) {
            return '';
        }

        $parts = [];

        foreach ($value as $key => $item) {
            $parts[] = sprintf('-e %s=%s', (string) $key, (string) $item);
        }

        return implode(' ', $parts);
    }
}
