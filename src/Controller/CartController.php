<?php
namespace App\Controller;

use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

class CartController extends AbstractController
{
    private $cartService;
    private $stripePublicKey;

    public function __construct(CartService $cartService, string $stripePublicKey)
    {
        $this->cartService = $cartService;
        $this->stripePublicKey = $stripePublicKey;
    }

    

    #[Route('/cart/remove/{id}/{size}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(int $id, string $size): RedirectResponse
    {
        $user = $this->getUser();

        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour modifier votre panier.');
            return $this->redirectToRoute('app_login');
        }

        $removed = $this->cartService->removeCartItemByProductAndSize($user, $id, $size);

        if ($removed) {
            $this->addFlash('success', 'Article supprimé du panier.');
        } else {
            $this->addFlash('error', 'Article introuvable dans le panier.');
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/cart', name: 'app_cart')]
    public function index(): Response
    {
        $user = $this->getUser();

        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour voir votre panier.');
            return $this->redirectToRoute('app_login');
        }

        $cartItems = $this->cartService->getCartItems($user);

        $itemsWithSubtotal = [];
        foreach ($cartItems as $item) {
            $itemsWithSubtotal[] = [
                'product' => $item->getProduct(),
                'size' => $item->getSize(),
                'quantity' => $item->getQuantity(),
                'subtotal' => $item->getProduct()->getPrice() * $item->getQuantity(),
            ];
        }

        $total = $this->cartService->getTotal($user);

        return $this->render('cart/index.html.twig', [
            'cartItems' => $itemsWithSubtotal,
            'total' => $total,
            'stripe_public_key' => $this->stripePublicKey,
        ]);
    }

}
