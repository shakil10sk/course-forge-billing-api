<?php

namespace App\Enums;

enum UsageMetric: string
{
    case ApiCall = 'api_call';
    case AiTokens = 'ai_tokens';

    public function label(): string
    {
        return match ($this) {
            self::ApiCall => 'API calls',
            self::AiTokens => 'AI tokens',
        };
    }

    public static function options(): array
    {
        return array_map(
            fn ($case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases()
        );
    }
}
