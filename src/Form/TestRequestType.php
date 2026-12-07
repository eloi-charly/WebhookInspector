<?php

namespace App\Form;

use App\Dto\TestRequestData;
use App\Entity\Endpoint;
use App\Repository\EndpointRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TestRequestType extends AbstractType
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
            ->add('endpoint', EntityType::class, [
                'class' => Endpoint::class,
                'label' => 'Endpoint',
                'choice_label' => static fn (Endpoint $endpoint): string => sprintf(
                    '%s (%s)',
                    $endpoint->getName(),
                    $endpoint->getEffectiveStatus()->label(),
                ),
                'query_builder' => static fn (EndpointRepository $repository) => $repository
                    ->createQueryBuilder('endpoint')
                    ->orderBy('endpoint.createdAt', 'DESC'),
                'placeholder' => 'Choisir un endpoint',
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('queryParameters', TextType::class, [
                'label' => 'Query parameters',
                'help' => 'Format clé=valeur, séparés par &.',
                'required' => false,
                'attr' => [
                    'class' => 'app-input app-input--mono',
                    'placeholder' => 'source=test&page=1',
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
                'label' => 'Body',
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
            'data_class' => TestRequestData::class,
        ]);
    }
}
