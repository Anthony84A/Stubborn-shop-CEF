<?php

namespace App\Tests\Service;

use App\Entity\CartItem;
use App\Entity\Product;
use App\Entity\User;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

class CartServiceTest extends TestCase
{
    private $entityManager;
    private $productRepository;
    private $cartItemRepository;
    private $cartService;
    private $user;

    protected function setUp(): void
    {
        // Mocks
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->productRepository = $this->createMock(EntityRepository::class);
        $this->cartItemRepository = $this->createMock(EntityRepository::class);

        
        $this->entityManager->method('getRepository')->willReturnMap([
            [Product::class, $this->productRepository],
            [CartItem::class, $this->cartItemRepository]
        ]);

        $this->cartService = new CartService($this->entityManager);

        
        $this->user = new User();
    }

    public function testAddProductToCartNewItem()
    {
        $product = (new Product())->setName('Sweat')->setPrice(50);

        $this->cartItemRepository->method('findOneBy')->willReturn(null);

        $this->entityManager->expects($this->once())->method('persist');
        $this->entityManager->expects($this->once())->method('flush');

        $this->cartService->addProductToCart($this->user, $product, 'M');

        $this->assertTrue(true); 
    }

    public function testAddProductToCartExistingItemIncrementsQuantity()
    {
        $product = (new Product())->setName('Sweat')->setPrice(50);
        $cartItem = (new CartItem())
            ->setUser($this->user)
            ->setProduct($product)
            ->setSize('m')
            ->setQuantity(1);

        $this->cartItemRepository->method('findOneBy')->willReturn($cartItem);

        $this->entityManager->expects($this->once())->method('flush');

        $this->cartService->addProductToCart($this->user, $product, 'M');

        $this->assertEquals(2, $cartItem->getQuantity());
    }

    public function testGetTotalCalculatesCorrectly()
    {
        $product1 = (new Product())->setName('Sweat 1')->setPrice(50);
        $product2 = (new Product())->setName('Sweat 2')->setPrice(30);

        $item1 = (new CartItem())->setProduct($product1)->setQuantity(2);
        $item2 = (new CartItem())->setProduct($product2)->setQuantity(1);

        $this->cartItemRepository->method('findBy')->willReturn([$item1, $item2]);

        $total = $this->cartService->getTotal($this->user);

        $this->assertEquals(130, $total);
    }

    public function testRemoveCartItemByProductAndSizeRemovesItem()
    {
        $product = (new Product())->setName('Sweat')->setPrice(50);
        $cartItem = (new CartItem())
            ->setUser($this->user)
            ->setProduct($product)
            ->setSize('m');

        $this->productRepository->method('find')->willReturn($product);
        $this->cartItemRepository->method('findOneBy')->willReturn($cartItem);

        $this->entityManager->expects($this->once())->method('remove');
        $this->entityManager->expects($this->once())->method('flush');

        $result = $this->cartService->removeCartItemByProductAndSize($this->user, 1, 'M');

        $this->assertTrue($result);
    }
}
