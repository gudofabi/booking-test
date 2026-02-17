<?php

namespace App\Actions\Api\Payment;

use App\Models\Payment;

class ShowPaymentAction
{
    public static function handle(int $id): Payment
    {
        return Payment::query()->findOrFail($id);
    }
}
