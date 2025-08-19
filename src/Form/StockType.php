<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        foreach ($options['sizes'] as $size) {
            $builder->add($size, IntegerType::class, [
                'label' => 'Stock Taille ' . $size,
                'required' => false,
                'empty_data' => '0', 
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null, 
            'sizes' => ['XS', 'S', 'M', 'L', 'XL'],
        ]);
    }
}
