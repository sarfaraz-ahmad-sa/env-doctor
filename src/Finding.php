<?php

declare(strict_types=1);

namespace EnvDoctor;

final class Finding
{
    public const ERROR = 'error';
    public const WARNING = 'warning';
    public const INFO = 'info';

    public function __construct(
        public readonly string $severity,
        public readonly string $code,
        public readonly string $message,
        public readonly string $advice = '',
    ) {
    }

    /** @return array{severity:string,code:string,message:string,advice:string} */
    public function toArray(): array
    {
        return [
            'severity' => $this->severity,
            'code' => $this->code,
            'message' => $this->message,
            'advice' => $this->advice,
        ];
    }
}
