<?php

declare(strict_types=1);

namespace VastAiClient\VastAi;

use VastAiClient\Config\Environment;
use VastAiClient\Exception\ApiException;
use VastAiClient\Http\HttpClientInterface;
use VastAiClient\Http\Response;

final class VastAiClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly Environment $environment,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listInstances(): array
    {
        $response = $this->request(
            'GET',
            $this->environment->baseUri() . '/instances/?owner=me',
            $this->authHeaders(),
        );

        /** @var array<string, mixed> $payload */
        $payload = $this->decodeBody($response);

        return $this->extractList($payload, 'instances');
    }

    /**
     * @return array<string, mixed>
     */
    public function createInstance(CreateInstanceRequest $request): array
    {
        $response = $this->request(
            'PUT',
            $this->environment->baseUri() . '/asks/' . rawurlencode((string) $request->offerId) . '/',
            $this->authHeaders(),
            $request->toArray(),
        );

        /** @var array<string, mixed> $payload */
        $payload = $this->decodeBody($response);

        return $payload;
    }

    public function destroyInstance(string $instanceId): void
    {
        $this->request(
            'DELETE',
            $this->environment->baseUri() . '/instances/' . rawurlencode($instanceId) . '/',
            $this->authHeaders(),
        );
    }

    /**
     * @param array<string, mixed> $filters
     * @param list<array{0: string, 1: string}> $order
     * @return list<array<string, mixed>>
     */
    public function searchOffers(array $filters, array $order, int $limit): array
    {
        $response = $this->request(
            'POST',
            $this->environment->baseUri() . '/bundles/',
            $this->authHeaders(),
            [
                'q' => $filters,
                'order' => $order,
                'limit' => $limit,
            ],
        );

        /** @var array<string, mixed> $payload */
        $payload = $this->decodeBody($response);

        return $this->extractList($payload, 'offers');
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $json
     */
    private function request(string $method, string $url, array $headers, ?array $json = null): Response
    {
        $response = $this->httpClient->request($method, $url, $headers, $json);

        if ($response->statusCode() >= 400) {
            throw new ApiException(
                'Request failed.',
                $response->statusCode(),
                $response->body(),
            );
        }

        return $response;
    }

    /**
     * @return array<string, mixed>|list<mixed>
     */
    private function decodeBody(Response $response): array
    {
        $body = trim($response->body());

        if ($body === '') {
            return [];
        }

        return $response->json();
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->environment->apiKey(),
        ];
    }

    /**
     * @param array<string, mixed>|list<mixed> $payload
     * @return list<array<string, mixed>>
     */
    private function extractList(array $payload, string $key): array
    {
        $value = $payload;

        if (!array_is_list($payload)) {
            $value = $payload[$key] ?? [];
        }

        if (!is_array($value)) {
            return [];
        }

        if (array_is_list($value)) {
            /** @var list<array<string, mixed>> $value */
            return array_values(array_filter($value, 'is_array'));
        }

        /** @var array<string, mixed> $value */
        return [$value];
    }
}
