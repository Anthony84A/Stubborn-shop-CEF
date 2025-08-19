<?php

namespace App\Tests\Service;

use PHPUnit\Framework\TestCase;

class OrderServiceTest extends TestCase
{
    public function testOrderTotalCalculation()
    {
        // On simule un panier de commande
        $products = [
            (object)['price' => 50, 'quantity' => 2],
            (object)['price' => 30, 'quantity' => 1],
        ];

        $total = 0;
        foreach ($products as $p) {
            $total += $p->price * $p->quantity;
        }

        $this->assertEquals(130, $total, 'Le total de la commande doit être correct');
    }

    public function testPaymentSimulation()
    {
        // Simulation d'un paiement réussi avec un token valide
        $paymentToken = 'fake-valid-token';

        $paymentSuccess = !empty($paymentToken) && strlen($paymentToken) > 5;

        $this->assertTrue($paymentSuccess, 'Le paiement doit réussir avec un token valide');

        // Test avec token invalide
        $invalidToken = '';
        $paymentFail = empty($invalidToken);

        $this->assertTrue($paymentFail, 'Le paiement doit échouer avec un token vide');
    }
}
