<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_products')]
    public function index(Request $request, ProductRepository $productRepository): Response
    {
        
        $priceRange = $request->query->get('price_range', '');

        
        $ranges = [
            '10-29' => [10, 29],
            '29-35' => [29, 35],
            '35-50' => [35, 50],
        ];

        if ($priceRange && isset($ranges[$priceRange])) {
            [$min, $max] = $ranges[$priceRange];

            
            $products = $productRepository->createQueryBuilder('p')
                ->andWhere('p.price >= :min AND p.price <= :max')
                ->setParameter('min', $min)
                ->setParameter('max', $max)
                ->getQuery()
                ->getResult();
        } else {
            
            $products = $productRepository->findAll();
            $priceRange = ''; 
        }

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'priceRange' => $priceRange,
        ]);
    }


    #[Route('/product/{id}/add-to-cart', name: 'app_product_add_to_cart', methods: ['POST'])]
    public function addToCart(int $id, Request $request, ProductRepository $productRepository, CartService $cartService): RedirectResponse
    {
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour ajouter au panier.');
            return $this->redirectToRoute('app_login');
        }

        $product = $productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Produit non trouvé');
        }

        $size = $request->request->get('size');
        if (!$size || !in_array($size, $product::SIZES)) {
            $this->addFlash('error', 'Veuillez sélectionner une taille valide.');
            return $this->redirectToRoute('app_product_show', ['id' => $id]);
        }

        $cartService->addProductToCart($user, $product, $size);

        $this->addFlash('success', 'Produit ajouté au panier.');

        return $this->redirectToRoute('app_product_show', ['id' => $id]);
    }

    #[Route('/product/{id}', name: 'app_product_show')]
    public function show(int $id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Produit non trouvé');
        }

        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }
}
