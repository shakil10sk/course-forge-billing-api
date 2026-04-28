<?php

namespace App\Enums;

enum PlanSlug: string
{
    case FreeTrial = 'free_trial';
    case Starter = 'starter';
    case Pro = 'pro';
    case Team = 'team';

    public function label(): string
    {
        return match ($this) {
            self::FreeTrial => 'Free Trial',
            self::Starter => 'Starter',
            self::Pro => 'Pro',
            self::Team => 'Team',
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
