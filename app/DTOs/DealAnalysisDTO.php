<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Результат анализа сделки
 */
readonly class DealAnalysisDTO
{
    /**
     * @param array<string> $reasons
     * @param array<string, mixed> $stats
     */
    public function __construct(
        public bool $isDeal,
        public array $reasons,
        public array $stats
    ) {
    }

    public static function noDeal(): self
    {
        return new self(
            isDeal: false,
            reasons: [],
            stats: []
        );
    }
}
