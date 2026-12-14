<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Why a visitor asks for a session. Tells Sofya which clients the site brings in.
 */
enum BookingGoal: string implements HasLabel
{
    case BackOrNeckPain = 'back_or_neck_pain';
    case InjuryRecovery = 'injury_recovery';
    case AthleteOrDancer = 'athlete_or_dancer';
    case PregnancyOrPostnatal = 'pregnancy_or_postnatal';
    case NewToPilates = 'new_to_pilates';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::BackOrNeckPain => 'Back or neck pain',
            self::InjuryRecovery => 'Recovering from injury or surgery',
            self::AthleteOrDancer => 'Athlete or dancer',
            self::PregnancyOrPostnatal => 'Pregnancy or postnatal',
            self::NewToPilates => 'New to Pilates',
            self::Other => 'Other',
        };
    }
}
