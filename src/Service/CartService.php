<?php
namespace App\Service;

use App\Entity\CartItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class CartService
{
    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    
    public function addProductToCart(User $user, Product $product, string $size): void
    {
        $size = strtolower($size);

        $cartItem = $this->em->getRepository(CartItem::class)
            ->findOneBy([
                'user' => $user,
                'product' => $product,
                'size' => $size,
            ]);

        if ($cartItem) {
            
            $cartItem->setQuantity($cartItem->getQuantity() + 1);
        } else {
            $cartItem = new CartItem();
            $cartItem->setUser($user);
            $cartItem->setProduct($product);
            $cartItem->setSize($size);
            $cartItem->setQuantity(1);
            $this->em->persist($cartItem);
        }

        $this->em->flush();
    }

    // Récupère tous les items du panier de l'utilisateur
    public function getCartItems(User $user)
    {
        return $this->em->getRepository(CartItem::class)
            ->findBy(['user' => $user]);
    }

    // Retirer un item du panier directement via l'entité CartItem
    public function removeCartItem(CartItem $cartItem): void
    {
        $this->em->remove($cartItem);
        $this->em->flush();
    }

    // Supprimer un item du panier par productId et taille (case insensitive)
    public function removeCartItemByProductAndSize(User $user, int $productId, string $size): bool
    {
        $size = strtolower($size);

        $product = $this->em->getRepository(Product::class)->find($productId);
        if (!$product) {
            return false;
        }

        $cartItem = $this->em->getRepository(CartItem::class)->findOneBy([
            'user' => $user,
            'product' => $product,
            'size' => $size,
        ]);

        if (!$cartItem) {
            return false;
        }

        $this->em->remove($cartItem);
        $this->em->flush();

        return true;
    }

    // Calculer le total du panier
    public function getTotal(User $user): float
    {
        $items = $this->getCartItems($user);
        $total = 0;

        foreach ($items as $item) {
            $total += $item->getProduct()->getPrice() * $item->getQuantity();
        }

        return $total;
    }
}
