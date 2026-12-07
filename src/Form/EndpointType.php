<?php

namespace App\Form;

use App\Entity\Endpoint;
use App\Enum\EndpointAllowedMethodsEnum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class EndpointType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de l’endpoint',
                'help' => 'Pour retrouver facilement l’endpoint dans votre liste.',
                'attr' => [
                    'class' => 'app-input',
                    'placeholder' => 'Shopify commandes',
                    'autocomplete' => 'off',
                ],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('allowedMethods', EnumType::class, [
                'class' => EndpointAllowedMethodsEnum::class,
                'label' => 'Méthode autorisée',
                'choice_label' => static fn (EndpointAllowedMethodsEnum $choice): string => $choice->label(),
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Endpoint::class,
        ]);
    }
}
