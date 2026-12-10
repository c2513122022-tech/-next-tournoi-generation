<?php

namespace App\Services;

class Finance
{
    public function balance(int $expected, int $paid): array
    {
        return ['remaining_cents' => max(0, $expected - $paid), 'payment_status' => match (true) {
            $expected === 0 => 'Gratuit', $paid >= $expected => 'Payé', $paid > 0 => 'Partiel', default => 'En attente',
        }];
    }
}
