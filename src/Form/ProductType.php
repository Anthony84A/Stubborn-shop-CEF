<?php

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du sweat-shirt',
            ])
            ->add('price', MoneyType::class, [
                'currency' => 'EUR',
                'label' => 'Prix (€)',
            ])
            ->add('image', FileType::class, [
                'label' => 'Image du sweat-shirt',
                'required' => false,
                'mapped' => false, 
            ])
            ->add('isFeatured', CheckboxType::class, [
                'label' => 'Mettre en avant sur la page d’accueil',
                'required' => false,
            ])
            ->add('stock', StockType::class, [
                'label' => 'Stock par taille',
                'sizes' => Product::SIZES,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
