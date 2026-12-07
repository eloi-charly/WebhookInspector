<?php

namespace App\Form;

use App\Dto\ReplayData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ReplayType extends AbstractType
{
    /**
     * @var list<string>
     */
    private const array METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('method', ChoiceType::class, [
                'label' => 'Méthode',
                'choices' => array_combine(self::METHODS, self::METHODS),
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('destinationUrl', TextType::class, [
                'label' => 'URL de destination',
                'help' => 'URL externe qui recevra le rejeu modifié.',
                'attr' => [
                    'class' => 'app-input app-input--mono',
                    'placeholder' => 'https://my-application.com/api/webhooks/orders',
                ],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('headers', TextareaType::class, [
                'label' => 'Headers',
                'help' => 'Une ligne par header, au format Nom: valeur.',
                'required' => false,
                'attr' => [
                    'class' => 'app-input app-input--mono app-textarea',
                    'rows' => 5,
                    'spellcheck' => 'false',
                ],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('body', TextareaType::class, [
                'label' => 'Body (modifié)',
                'required' => false,
                'attr' => [
                    'class' => 'app-input app-input--mono app-textarea',
                    'rows' => 8,
                    'spellcheck' => 'false',
                ],
                'row_attr' => ['class' => 'app-field'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReplayData::class,
        ]);
    }
}
