<?php

namespace App\Form;

use App\Dto\ReplayData;
use App\Entity\CapturedRequest;
use App\Repository\CapturedRequestRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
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
        if ($options['show_source']) {
            $builder->add('capturedRequest', EntityType::class, [
                'class' => CapturedRequest::class,
                'label' => 'Requête source',
                'choice_label' => static fn (CapturedRequest $capturedRequest): string => sprintf(
                    '%s · %s · %s · %s',
                    $capturedRequest->getIdentifier(),
                    $capturedRequest->getMethod() ?? '—',
                    $capturedRequest->getEndpoint()?->getName() ?? 'Sans endpoint',
                    $capturedRequest->getReceivedAt()?->format('d/m/Y H:i') ?? '—',
                ),
                'query_builder' => static fn (CapturedRequestRepository $repository) => $repository
                    ->createQueryBuilder('captured_request')
                    ->orderBy('captured_request.receivedAt', 'DESC')
                    ->addOrderBy('captured_request.id', 'DESC'),
                'placeholder' => 'Choisir une requête capturée',
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ]);
        }

        $builder
            ->add('method', ChoiceType::class, [
                'label' => 'Méthode',
                'choices' => array_combine(self::METHODS, self::METHODS),
                // '' plutôt que null : ReplayData::$method est un string typé,
                // sinon une soumission vide lève InvalidTypeException (500).
                'empty_data' => '',
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('destinationUrl', TextType::class, [
                'label' => 'URL de destination',
                // Idem : '' plutôt que null pour ReplayData::$destinationUrl,
                // afin qu'une URL vide affiche l'erreur NotBlank au lieu d'un 500.
                'empty_data' => '',
                'help' => 'URL externe qui recevra le rejeu modifié. Les adresses locales, privées et réservées sont bloquées.',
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
                'empty_data' => '',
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
                'empty_data' => '',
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
            'show_source' => true,
        ]);
        $resolver->setAllowedTypes('show_source', 'bool');
    }
}
