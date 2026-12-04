<?php
declare(strict_types=1);

namespace App\Services\EBelge;

final class ProviderResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message = '',
        public readonly ?string $status = null,
        public readonly array $data = [],
    ) {
    }

    public static function ok(string $message = '', ?string $status = null, array $data = []): self
    {
        return new self(true, $message, $status, $data);
    }

    public static function fail(string $message, ?string $status = 'HATA', array $data = []): self
    {
        return new self(false, $message, $status, $data);
    }
}
