<?php

namespace App\Form;

use App\Entity\Endpoint;
use App\Enum\EndpointLifetimeEnum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CreateEndpointType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('lifetime', EnumType::class, [
            'class' => EndpointLifetimeEnum::class,
            'label' => 'Durée de vie',
            'choice_label' => static fn (EndpointLifetimeEnum $choice): string => $choice->label(),
            'data' => EndpointLifetimeEnum::ONE_DAY,
            'mapped' => false,
            'expanded' => true,
            'row_attr' => ['class' => 'app-field app-fieldset'],
        ]);
    }

    public function getParent(): string
    {
        return EndpointType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Endpoint::class,
        ]);
    }
}
