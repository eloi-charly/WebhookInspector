<?php

namespace App\Form;

use App\Entity\Endpoint;
use App\Enum\EndpointLifetimeEnum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class QuickEndpointType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de l’endpoint',
                'attr' => [
                    'class' => 'home-control',
                    'placeholder' => 'Ex. : Shopify commandes',
                    'autocomplete' => 'off',
                    'maxlength' => 255,
                ],
                'constraints' => [
                    new NotBlank(message: 'Donnez un nom à votre endpoint.'),
                    new Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('lifetime', EnumType::class, [
                'class' => EndpointLifetimeEnum::class,
                'label' => 'Durée de vie',
                'choice_label' => static fn (EndpointLifetimeEnum $choice): string => $choice->label(),
                'choices' => [
                    EndpointLifetimeEnum::ONE_DAY,
                    EndpointLifetimeEnum::ONE_HOUR,
                    EndpointLifetimeEnum::SEVEN_DAYS,
                ],
                'data' => EndpointLifetimeEnum::ONE_DAY,
                'mapped' => false,
                'attr' => ['class' => 'home-control'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Endpoint::class,
            'csrf_token_id' => 'quick_endpoint',
        ]);
    }
}
