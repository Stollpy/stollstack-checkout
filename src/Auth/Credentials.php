<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Auth;

final class Credentials
{
    public function __construct(
        public readonly string $key,
        public readonly string $secret,
        public readonly ?string $webhookSecret = null,
        public readonly ?string $accountId = null,
        public readonly array $extra = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            key: $data['key'] ?? '',
            secret: $data['secret'] ?? '',
            webhookSecret: $data['webhook_secret'] ?? null,
            accountId: $data['account_id'] ?? null,
            extra: $data['extra'] ?? [],
        );
    }
}
