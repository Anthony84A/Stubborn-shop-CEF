<?php

namespace App\DataFixtures;

use App\Entity\Product;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ProductFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $items = [
            ['Blackbelt', 29.90, 'blackbelt.jpeg', true],
            ['BlueBelt', 29.90, 'bluebelt.jpeg', false],
            ['Street', 34.50, 'street.jpeg', false],
            ['Pokeball', 45.00, 'pokeball.jpeg', true],
            ['PinkLady', 29.90, 'pinklady.jpeg', false],
            ['Snow', 32.00, 'snow.jpeg', false],
            ['Greyback', 28.50, 'greyback.jpeg', false],
            ['BlueCloud', 45.00, 'bluecloud.jpeg', false],
            ['BornInUsa', 59.90, 'borninusa.jpeg', true],
            ['GreenSchool', 42.20, 'greenschool.jpeg', false],
        ];

        foreach ($items as [$name, $price, $image, $featured]) {
            $product = new Product();
            $product->setName($name)
                ->setPrice($price)
                ->setImage($image)
                ->setIsFeatured($featured);

            $stock = [];
            foreach (Product::SIZES as $size) {
                $stock[$size] = 5;
            }
            $product->setStock($stock);

            $manager->persist($product);
        }

        $manager->flush();
    }
}
