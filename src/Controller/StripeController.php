<?php

namespace App\Controller;

use App\Service\CartService;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class StripeController extends AbstractController
{
    private $params;
    private $cartService;

    public function __construct(ParameterBagInterface $params, CartService $cartService)
    {
        $this->params = $params;
        $this->cartService = $cartService;
    }

    #[Route('/create-checkout-session', name: 'app_create_checkout_session', methods: ['POST'])]
    public function createCheckoutSession(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        Stripe::setApiKey($this->params->get('stripe.secret_key'));

        $user = $this->getUser();
        $cartItems = $this->cartService->getCartItems($user);

        if (empty($cartItems)) {
            return new JsonResponse(['error' => 'Votre panier est vide.'], 400);
        }

        $lineItems = [];
        foreach ($cartItems as $item) {
            $product = $item->getProduct();
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => $product->getName(),
                        'description' => 'Taille : ' . $item->getSize(),
                    ],
                    'unit_amount' => intval($product->getPrice() * 100), // centimes, int obligatoire
                ],
                'quantity' => $item->getQuantity(),
            ];
        }

        $successUrl = $this->generateUrl('app_payment_success', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $cancelUrl = $this->generateUrl('app_payment_cancel', [], UrlGeneratorInterface::ABSOLUTE_URL);

        try {
            $session = StripeSession::create([
                'payment_method_types' => ['card'],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }

        return new JsonResponse(['id' => $session->id]);
    }

    #[Route('/payment/success', name: 'app_payment_success')]
    public function success()
    {
        $this->addFlash('success', 'Paiement réussi, merci pour votre achat !');
        return $this->redirectToRoute('app_products');
    }

    #[Route('/payment/cancel', name: 'app_payment_cancel')]
    public function cancel()
    {
        $this->addFlash('error', 'Paiement annulé. Vous pouvez réessayer.');
        return $this->redirectToRoute('app_cart');
    }
}
