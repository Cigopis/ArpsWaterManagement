<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WaterMeterReading;

class WaterMeterReadingPolicy
{
    /**
     * Determine whether the user can update the reading.
     */
    public function update(User $user, WaterMeterReading $waterMeterReading): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $waterMeterReading->user_id === $user->id && ! $waterMeterReading->isVerified();
    }

    /**
     * Determine whether the user can delete the reading.
     */
    public function delete(User $user, WaterMeterReading $waterMeterReading): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $waterMeterReading->user_id === $user->id && ! $waterMeterReading->isVerified();
    }

    /**
     * Determine whether the user can verify the reading.
     */
    public function verify(User $user, WaterMeterReading $waterMeterReading): bool
    {
        return $user->isAdmin();
    }
}
