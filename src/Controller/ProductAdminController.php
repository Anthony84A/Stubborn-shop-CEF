<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin')]
final class ProductAdminController extends AbstractController
{
    #[Route('', name: 'app_product_admin_index', methods: ['GET','POST'])]
    public function index(
        ProductRepository $productRepository,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $products = $productRepository->findAll();

        $newProduct = new Product();
        $form = $this->createForm(ProductType::class, $newProduct);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();
            if ($imageFile) {
                $this->handleImageUpload($newProduct, $imageFile, $slugger);
            }

            $entityManager->persist($newProduct);
            $entityManager->flush();

            $this->addFlash('success', 'Sweat-shirt ajouté avec succès.');
            return $this->redirectToRoute('app_product_admin_index');
        }

        return $this->render('product_admin/index.html.twig', [
            'products' => $products,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_product_admin_edit', methods: ['POST'])]
    public function edit(
        Product $product,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('edit'.$product->getId(), $submittedToken)) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('app_product_admin_index');
        }

        $product->setName($request->request->get('name', $product->getName()));
        $product->setPrice((float)$request->request->get('price', $product->getPrice()));
        $product->setIsFeatured($request->request->has('isFeatured'));

        // Mise à jour du stock
        $stockData = $request->request->all('stock') ?: [];
        $cleanStock = [];
        foreach (Product::SIZES as $size) {
            $cleanStock[$size] = isset($stockData[$size]) ? (int)$stockData[$size] : 0;
        }
        $product->setStock($cleanStock);

        // Gestion image
        $imageFile = $request->files->get('image');
        if ($imageFile) {
            $this->handleImageUpload($product, $imageFile, $slugger);
        }

        $entityManager->flush();
        $this->addFlash('success', 'Sweat-shirt modifié avec succès.');

        return $this->redirectToRoute('app_product_admin_index');
    }

    #[Route('/{id}', name: 'app_product_admin_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Product $product,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
            $this->addFlash('success', 'Sweat-shirt supprimé avec succès.');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide.');
        }

        return $this->redirectToRoute('app_product_admin_index');
    }

    private function handleImageUpload(Product $product, $imageFile, SluggerInterface $slugger): void
    {
        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('images_directory'),
                    $newFilename
                );
                $product->setImage($newFilename);
            } catch (FileException $e) {
                $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
            }
        }
    }
}
